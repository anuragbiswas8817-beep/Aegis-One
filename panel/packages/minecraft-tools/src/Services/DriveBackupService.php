<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\MultipartStream;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Services\Extensions\ExtensionRepository;
use AegisOneExtensions\MinecraftTools\Models\DriveBackup;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Support\ServerFileRestore;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Google Drive backup creation, verified download, and confirmed restore. */
final class DriveBackupService implements TaskHandler
{
    private const string RESTORE_ROOT = '/minecraft-tools/drive-restore';
    private const int MAX_REMOTE_BYTES = 2 * 1024 * 1024 * 1024;
    private const int MAX_RESTORE_BYTES = 256 * 1024 * 1024;

    public function __construct(
        private readonly MinecraftTaskService $tasks,
        private readonly ExtensionRepository $extensions,
    ) {}

    public function configured(): bool
    {
        return $this->setting('drive_client_id') !== ''
            && $this->setting('drive_client_secret') !== ''
            && $this->setting('drive_refresh_token') !== '';
    }

    public function start(Server $server, array $input, ?User $actor = null): DriveBackup
    {
        if (! $this->configured()) {
            throw new InvalidArgumentException('An administrator must configure Google Drive OAuth before creating Drive backups.');
        }
        $name = ServerPath::name((string) ($input['name'] ?? 'Drive backup '.now()->format('Y-m-d-H-i')));
        $backup = DriveBackup::query()->create([
            'uuid' => Str::uuid()->toString(),
            'server_id' => $server->id,
            'requested_by' => $actor?->id,
            'name' => $name,
            'status' => DriveBackup::PENDING,
        ]);
        try {
            $this->tasks->start($server, 'drive_backup', ['drive_backup_id' => $backup->id], $actor, 'drive:'.$backup->uuid);
        } catch (Throwable) {
            $backup->forceFill(['status' => DriveBackup::FAILED, 'error' => 'The backup could not be queued.', 'completed_at' => now()])->save();
            throw new InvalidArgumentException('The Drive backup could not be queued; check the queue worker.');
        }

        return $backup->fresh(['server', 'requestedBy']) ?? $backup;
    }

    public function execute(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! $task->server instanceof Server) {
            return;
        }
        $backup = $this->model($task->server, (int) ($task->payload['drive_backup_id'] ?? 0));
        if (! in_array($backup->status, [DriveBackup::PENDING, DriveBackup::RUNNING], true)) {
            return;
        }
        $backup->forceFill(['status' => DriveBackup::RUNNING, 'error' => null])->save();
        $temporary = ['path' => null];
        try {
            $archive = ServerBackup::for($task->server)->create('drive-'.$backup->uuid, $task->requestedBy);
            $backup->forceFill(['local_path' => $archive['path']])->save();
            $url = ServerFiles::for($task->server)->downloadUrl($archive['path'], $task->requestedBy);
            $temporary = $this->fetch($url, (int) ($archive['size'] ?? 0), null, $task->server);
            $remote = $this->upload($temporary['path'], $backup->name, $temporary['size'], $temporary['checksum']);
            // Persist the remote identifier before read-back verification. If the
            // network or checksum check fails, an administrator can still find
            // and remove the uploaded object instead of leaving an orphan.
            $backup->forceFill([
                'remote_id' => $remote['id'],
                'bytes' => $temporary['size'],
                'checksum' => $temporary['checksum'],
            ])->save();
            $verified = $this->remoteFile($backup);
            try {
                if ($verified['size'] !== $temporary['size']
                    || ! hash_equals($temporary['checksum'], $verified['checksum'])) {
                    throw new InvalidArgumentException('The uploaded Drive archive did not pass checksum verification.');
                }
            } finally {
                @unlink($verified['path']);
            }
            $backup->forceFill([
                'status' => DriveBackup::COMPLETED,
                'error' => null,
                'completed_at' => now(),
            ])->save();
            $this->tasks->complete($task, ['drive_backup_id' => $backup->id, 'remote_id' => $remote['id']], 'Drive backup uploaded and checksum verified.');
        } catch (Throwable) {
            $backup->forceFill([
                'status' => DriveBackup::FAILED,
                'error' => 'Drive backup failed. Check the Google Drive settings, queue log, and retained Wings archive.',
                'completed_at' => now(),
            ])->save();
            throw new InvalidArgumentException('The Drive backup failed; inspect the backup record and queue log.');
        } finally {
            if (is_string($temporary['path'] ?? null) && $temporary['path'] !== '') {
                @unlink($temporary['path']);
            }
        }
    }

    public function reconcile(MinecraftTask $task): void
    {
        // Drive upload is a bounded queue job; there is no Wings pull to reconcile.
    }

    /** @return list<array<string,mixed>> */
    public function list(Server $server): array
    {
        return DriveBackup::query()->with(['server', 'requestedBy'])
            ->where('server_id', $server->id)->latest('id')->limit(50)->get()
            ->map(fn (DriveBackup $backup): array => $backup->toApiArray())->all();
    }

    public function get(Server $server, int|string $id): DriveBackup
    {
        return $this->model($server, $id);
    }

    public function download(Server $server, int|string $id, ?User $actor = null): RedirectResponse|StreamedResponse
    {
        $backup = $this->model($server, $id);
        if ($backup->status !== DriveBackup::COMPLETED) {
            throw new InvalidArgumentException('Only completed Drive backups can be downloaded.');
        }
        if (is_string($backup->local_path) && $backup->local_path !== '' && ServerFiles::for($server)->exists($backup->local_path)) {
            $local = ServerBackup::for($server)->find($backup->local_path);

            return new RedirectResponse(ServerFiles::for($server)->downloadUrl($local['path'], $actor));
        }
        if (! is_string($backup->remote_id) || $backup->remote_id === '') {
            throw new InvalidArgumentException('This backup has no remote or local archive available.');
        }
        $temporary = $this->remoteFile($backup);
        $path = $temporary['path'];

        return new StreamedResponse(static function () use ($path): void {
            try {
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, 200, [
            'Content-Type' => 'application/gzip',
            'Content-Disposition' => 'attachment; filename="'.addslashes($backup->name).'"',
            'Content-Length' => (string) $temporary['size'],
        ]);
    }

    /** @return array<string,mixed> */
    public function restore(Server $server, int|string $id, string $confirmation, ?User $actor = null): array
    {
        $backup = $this->model($server, $id);
        if ($backup->status !== DriveBackup::COMPLETED || ! hash_equals('RESTORE '.$backup->name, $confirmation)) {
            throw new InvalidArgumentException('Type RESTORE followed by the exact backup name to confirm this restore.');
        }
        $this->assertOffline($server);
        $files = ServerFiles::for($server);
        $checksum = (string) $backup->checksum;
        if (preg_match('/^[a-f0-9]{64}$/D', $checksum) !== 1) {
            throw new InvalidArgumentException('This backup has no valid SHA-256 checksum; restore was refused.');
        }
        $path = null;
        $ownsStagedArchive = false;
        try {
            if (is_string($backup->local_path) && $backup->local_path !== '' && $files->exists($backup->local_path)) {
                $path = ServerBackup::for($server)->find($backup->local_path)['path'];
                $entry = $files->find($path);
                if ($entry === null || ! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)
                    || (int) ($entry['size'] ?? 0) > self::MAX_RESTORE_BYTES) {
                    throw new InvalidArgumentException('The local backup is missing or too large for the bounded restore API.');
                }
                $bytes = $files->read($path, self::MAX_RESTORE_BYTES);
                if (strlen($bytes) > self::MAX_RESTORE_BYTES || ! hash_equals($checksum, hash('sha256', $bytes))) {
                    throw new InvalidArgumentException('The local backup checksum does not match; restore was refused.');
                }
            } else {
                $temporary = $this->remoteFile($backup, self::MAX_RESTORE_BYTES);
                try {
                    if ($temporary['size'] > self::MAX_RESTORE_BYTES) {
                        throw new InvalidArgumentException('This remote archive is too large for the bounded restore API; download it and restore it manually.');
                    }
                    $bytes = file_get_contents($temporary['path']);
                    if (! is_string($bytes) || ! hash_equals($checksum, hash('sha256', $bytes))) {
                        throw new InvalidArgumentException('The remote backup checksum does not match; restore was refused.');
                    }
                    $files->ensureDirectory(self::RESTORE_ROOT, $actor);
                    $path = self::RESTORE_ROOT.'/'.$backup->uuid.'-'.bin2hex(random_bytes(6)).'.tar.gz';
                    if ($files->exists($path)) {
                        throw new InvalidArgumentException('A Drive restore staging archive already exists; try again.');
                    }
                    $ownsStagedArchive = true;
                    $files->write($path, $bytes, $actor);
                    $stagedBytes = $files->read($path, self::MAX_RESTORE_BYTES);
                    if (! hash_equals($checksum, hash('sha256', $stagedBytes))) {
                        throw new InvalidArgumentException('The staged Drive archive checksum does not match; restore was refused.');
                    }
                } finally {
                    @unlink($temporary['path']);
                }
            }

            if (! is_string($path) || $path === '') {
                throw new InvalidArgumentException('The Drive backup archive path could not be resolved.');
            }
            $safety = ServerBackup::for($server)->create('before-drive-restore-'.$backup->id, $actor);
            $working = '/minecraft-tools/incoming/drive-restore-'.$backup->uuid.'-'.bin2hex(random_bytes(6));
            $restored = ServerFileRestore::restore($files, $path, $working, $actor);

            return [
                'backup' => $backup->toApiArray(),
                'safety_backup' => $safety,
                'restored' => $restored['restored'],
                'retained' => $restored['retained'],
            ];
        } finally {
            if ($ownsStagedArchive && is_string($path) && str_starts_with($path, self::RESTORE_ROOT.'/') && $files->exists($path)) {
                try {
                    $files->delete($path, $actor);
                } catch (Throwable) {
                    // The retained staging archive is safe to inspect and remove later.
                }
            }
        }
    }

    public function delete(Server $server, int|string $id, string $confirmation, ?User $actor = null): void
    {
        $backup = $this->model($server, $id);
        if (in_array($backup->status, [DriveBackup::PENDING, DriveBackup::RUNNING], true)) {
            throw new InvalidArgumentException('Wait for the Drive upload to finish before deleting this backup.');
        }
        if (! hash_equals('DELETE '.$backup->name, $confirmation)) {
            throw new InvalidArgumentException('Type DELETE followed by the exact backup name to permanently delete it.');
        }
        if (is_string($backup->remote_id) && $backup->remote_id !== '') {
            $client = new Client(['verify' => true, 'http_errors' => false, 'timeout' => 30]);
            $response = $client->request('DELETE', 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($backup->remote_id), [
                'headers' => ['Authorization' => 'Bearer '.$this->accessToken()],
            ]);
            if ($response->getStatusCode() >= 400 && $response->getStatusCode() !== 404) {
                throw new InvalidArgumentException('Google Drive could not delete the remote backup; no local record was removed.');
            }
        }
        if (is_string($backup->local_path) && $backup->local_path !== '' && ServerFiles::for($server)->exists($backup->local_path)) {
            $local = ServerBackup::for($server)->find($backup->local_path);
            ServerFiles::for($server)->delete($local['path'], $actor);
        }
        $backup->delete();
    }

    /** @return array{id:string} */
    private function upload(string $path, string $name, int $size, string $checksum): array
    {
        $actualSize = filesize($path);
        $actualChecksum = hash_file('sha256', $path);
        if ($actualSize === false || $actualChecksum === false || $actualSize !== $size
            || ! hash_equals(mb_strtolower($checksum), $actualChecksum)) {
            throw new InvalidArgumentException('The temporary backup changed before upload; the upload was refused.');
        }
        $boundary = '----AegisOne'.bin2hex(random_bytes(12));
        $metadata = ['name' => $name, 'mimeType' => 'application/gzip'];
        $folder = $this->setting('drive_folder_id');
        if ($folder !== '') {
            if (! preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $folder)) {
                throw new InvalidArgumentException('The configured Drive folder ID is invalid.');
            }
            $metadata['parents'] = [$folder];
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('The backup archive could not be read for upload.');
        }
        try {
            $body = new MultipartStream([
                ['name' => 'metadata', 'headers' => ['Content-Type' => 'application/json; charset=UTF-8'], 'contents' => json_encode($metadata, JSON_THROW_ON_ERROR)],
                ['name' => 'file', 'filename' => $name, 'headers' => ['Content-Type' => 'application/gzip'], 'contents' => $handle],
            ], $boundary);
            $client = new Client(['verify' => true, 'http_errors' => false, 'timeout' => 600, 'connect_timeout' => 15]);
            $response = $client->request('POST', 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,size,createdTime', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->accessToken(),
                    'Content-Type' => 'multipart/related; boundary='.$boundary,
                ],
                'body' => $body,
            ]);
            $data = json_decode((string) $response->getBody(), true);
            if ($response->getStatusCode() >= 400 || ! is_array($data) || ! is_string($data['id'] ?? null) || $data['id'] === '') {
                throw new InvalidArgumentException('Google Drive rejected the backup upload.');
            }
            if (isset($data['size']) && (! is_numeric($data['size']) || (int) $data['size'] !== $size)) {
                throw new InvalidArgumentException('Google Drive returned a different backup size.');
            }

            return ['id' => $data['id']];
        } finally {
            fclose($handle);
        }
    }

    /** @return array{path:string,size:int,checksum:string} */
    private function remoteFile(DriveBackup $backup, ?int $maxBytes = null): array
    {
        $checksum = (string) $backup->checksum;
        if (preg_match('/^[a-f0-9]{64}$/D', $checksum) !== 1 || ! is_string($backup->remote_id) || $backup->remote_id === '') {
            throw new InvalidArgumentException('The Drive backup has no verifiable remote archive or SHA-256 checksum.');
        }
        $url = 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($backup->remote_id).'?alt=media';
        $client = new Client(['verify' => true, 'http_errors' => false, 'timeout' => 600, 'connect_timeout' => 15]);
        $response = $client->request('GET', $url, [
            'headers' => ['Authorization' => 'Bearer '.$this->accessToken()],
            'stream' => true,
        ]);
        if ($response->getStatusCode() !== 200) {
            $response->getBody()->close();
            throw new InvalidArgumentException('Google Drive could not provide the backup archive.');
        }

        $expectedSize = is_numeric($backup->bytes) && (int) $backup->bytes > 0 ? (int) $backup->bytes : null;

        return $this->writeResponse($response, $expectedSize, $checksum, $maxBytes);
    }

    /** @return array{path:string,size:int,checksum:string} */
    private function fetch(string $url, int $expectedSize, ?string $expectedHash, Server $server): array
    {
        $parts = parse_url($url);
        $connection = parse_url($server->node->getConnectionAddress());
        $scheme = is_array($parts) ? mb_strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? mb_strtolower(rtrim((string) ($parts['host'] ?? ''), '.')) : '';
        $connectionScheme = is_array($connection) ? mb_strtolower((string) ($connection['scheme'] ?? '')) : '';
        $connectionHost = is_array($connection) ? mb_strtolower(rtrim((string) ($connection['host'] ?? ''), '.')) : '';
        $port = is_array($parts) ? (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)) : 0;
        $connectionPort = is_array($connection) ? (int) ($connection['port'] ?? ($connectionScheme === 'https' ? 443 : 80)) : 0;
        $query = [];
        parse_str(is_array($parts) ? (string) ($parts['query'] ?? '') : '', $query);
        if (! is_array($parts) || ! is_array($connection)
            || ! in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || ($parts['path'] ?? '') !== '/download/file'
            || $scheme !== $connectionScheme || $host !== $connectionHost || $port !== $connectionPort
            || isset($connection['user']) || isset($connection['pass']) || isset($connection['fragment'])
            || (($connection['path'] ?? '') !== '' && ($connection['path'] ?? '') !== '/')
            || array_keys($query) !== ['token'] || ! is_string($query['token'] ?? null) || $query['token'] === '') {
            throw new InvalidArgumentException('The Wings backup download URL does not match the configured node connection address.');
        }
        $client = new Client(['verify' => true, 'http_errors' => false, 'timeout' => 600, 'connect_timeout' => 15, 'allow_redirects' => false]);
        $response = $client->request('GET', $url, ['stream' => true]);
        if ($response->getStatusCode() !== 200) {
            $response->getBody()->close();
            throw new InvalidArgumentException('Wings could not provide the backup archive.');
        }

        return $this->writeResponse($response, $expectedSize > 0 ? $expectedSize : null, $expectedHash);
    }

    /** @return array{path:string,size:int,checksum:string} */
    private function writeResponse($response, ?int $expectedSize, ?string $expectedHash, ?int $maxBytes = null): array
    {
        $body = $response->getBody();
        $limit = $maxBytes ?? self::MAX_REMOTE_BYTES;
        if ($limit < 1 || $limit > self::MAX_REMOTE_BYTES) {
            $body->close();
            throw new InvalidArgumentException('The backup download limit is invalid.');
        }
        $declared = trim($response->getHeaderLine('Content-Length'));
        $declaredSize = null;
        if ($declared !== '') {
            $valid = ctype_digit($declared) && (int) $declared > 0
                && (int) $declared <= $limit
                && ($expectedSize === null || (int) $declared === $expectedSize);
            if (! $valid) {
                $body->close();
                throw new InvalidArgumentException('The backup response has an unsafe or unexpected Content-Length.');
            }
            $declaredSize = (int) $declared;
        }

        $path = tempnam(sys_get_temp_dir(), 'mt-drive-');
        if ($path === false) {
            $body->close();
            throw new InvalidArgumentException('A temporary backup file could not be created.');
        }
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            $body->close();
            @unlink($path);
            throw new InvalidArgumentException('A temporary backup file could not be opened.');
        }
        $hash = hash_init('sha256');
        $size = 0;
        try {
            while (! $body->eof()) {
                $chunk = $body->read(1024 * 1024);
                if ($chunk === '') {
                    if ($body->eof()) {
                        break;
                    }
                    throw new InvalidArgumentException('The backup response could not be read completely.');
                }
                $size += strlen($chunk);
                if ($size > $limit || ($expectedSize !== null && $size > $expectedSize)
                    || ($declaredSize !== null && $size > $declaredSize)) {
                    throw new InvalidArgumentException('The backup archive exceeds the safe download limit.');
                }
                hash_update($hash, $chunk);
                $offset = 0;
                $length = strlen($chunk);
                while ($offset < $length) {
                    $written = fwrite($handle, substr($chunk, $offset));
                    if ($written === false || $written === 0) {
                        throw new InvalidArgumentException('The temporary backup file could not be written.');
                    }
                    $offset += $written;
                }
            }
            if ($size < 1 || ($expectedSize !== null && $size !== $expectedSize)
                || ($declaredSize !== null && $size !== $declaredSize)) {
                throw new InvalidArgumentException('The backup archive size did not match the expected size.');
            }
            $checksum = hash_final($hash);
            if ($expectedHash !== null && $expectedHash !== '' && ! hash_equals(mb_strtolower($expectedHash), $checksum)) {
                throw new InvalidArgumentException('The backup archive checksum did not match.');
            }

            return ['path' => $path, 'size' => $size, 'checksum' => $checksum];
        } catch (Throwable $exception) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            @unlink($path);
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }
            throw new InvalidArgumentException('The backup archive could not be downloaded completely.');
        } finally {
            try {
                $body->close();
            } catch (Throwable) {
                // The downloaded temporary file has already been removed on failure.
            }
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }

    private function accessToken(): string
    {
        try {
            $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->setting('drive_client_id'),
                'client_secret' => $this->setting('drive_client_secret'),
                'refresh_token' => $this->setting('drive_refresh_token'),
                'grant_type' => 'refresh_token',
            ]);
            $token = $response->json('access_token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new InvalidArgumentException('Google Drive OAuth could not refresh an access token.');
            }

            return $token;
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new InvalidArgumentException('Google Drive OAuth could not be reached; check the administrator settings.');
        }
    }

    private function model(Server $server, int|string $id): DriveBackup
    {
        $query = DriveBackup::query()->with(['server', 'requestedBy'])->where('server_id', $server->id);
        $backup = ctype_digit((string) $id) ? $query->find((int) $id) : $query->where('uuid', (string) $id)->first();
        if (! $backup instanceof DriveBackup) {
            throw new InvalidArgumentException('The Drive backup was not found.');
        }

        return $backup;
    }

    private function setting(string $key): string
    {
        $value = $this->extensions->settings('minecraft-tools')->get($key, '');

        return is_string($value) ? trim($value) : '';
    }

    private function assertOffline(Server $server): void
    {
        $details = \AegisOne\Facades\Daemon::server($server)->details();
        $state = (string) ($details['state'] ?? $details['data']['state'] ?? '');
        if (! in_array($state, ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Stop the server and confirm its offline state before restoring a Drive backup.');
        }
    }
}
