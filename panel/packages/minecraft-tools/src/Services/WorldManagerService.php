<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Jobs\ReconcileMinecraftTask;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Support\ArchiveSecurity;
use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;
use AegisOneExtensions\MinecraftTools\Support\MoveRollback;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

/** World layout discovery and queued world lifecycle operations. */
final class WorldManagerService implements TaskHandler
{
    private const string STAGING = '/minecraft-tools/incoming';
    private const string EXPORTS = '/minecraft-tools/exports';
    private const string WORLD_MARKER = '.minecraft-tools-world';

    public function __construct(
        private readonly MinecraftTaskService $tasks,
        private readonly VersionManagerService $versions,
        private readonly ?DownloadUrlResolver $resolver = null,
    ) {}

    /** @return list<array<string, mixed>> */
    public function list(Server $server): array
    {
        $files = ServerFiles::for($server);
        $active = $this->activeLevel($server);
        $candidates = [];
        foreach ($files->list('/') as $entry) {
            if (! ($entry['directory'] ?? false) || ($entry['symlink'] ?? false)) {
                continue;
            }
            $name = (string) $entry['name'];
            if ($name === 'worlds') {
                foreach ($files->list($entry['path']) as $child) {
                    if (($child['directory'] ?? false) && ! ($child['symlink'] ?? false)) {
                        $candidates[$child['path']] = $child;
                    }
                }
                continue;
            }
            if (str_starts_with($name, 'world') || $files->exists($entry['path'].'/level.dat')
                || $files->exists($entry['path'].'/'.self::WORLD_MARKER)) {
                $candidates[$entry['path']] = $entry;
            }
        }
        $result = [];
        foreach ($candidates as $path => $entry) {
            $relative = ServerPath::relative($path);
            $result[] = [
                'name' => basename($path),
                'path' => $path,
                'active' => $active !== null && ($active === $relative || $active === basename($path)),
                'dimensions' => $this->dimensionPaths($files, $path),
                'size' => (int) ($entry['size'] ?? 0),
            ];
        }
        usort($result, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return $result;
    }

    /** @return array<string, mixed> */
    public function start(Server $server, array $input, ?User $actor = null): MinecraftTask
    {
        $action = (string) ($input['action'] ?? '');
        if (! in_array($action, ['create', 'set_active', 'duplicate', 'rename', 'delete', 'reset', 'upload', 'download'], true)) {
            throw new InvalidArgumentException('Unknown world action.');
        }
        if (in_array($action, ['create', 'set_active', 'duplicate', 'rename', 'delete', 'reset', 'upload'], true)) {
            $this->assertOffline($server);
        }
        $payload = ['action' => $action];
        $key = $action.':'.hash('sha256', json_encode($input, JSON_THROW_ON_ERROR));

        if ($action === 'create') {
            $name = $this->name((string) ($input['name'] ?? ''));
            $path = ServerPath::join('/', $name);
            if (ServerFiles::for($server)->exists($path)) {
                throw new InvalidArgumentException('A file or folder with that world name already exists.');
            }
            $payload += ['name' => $name, 'path' => $path, 'active' => (bool) ($input['active'] ?? false)];
        } elseif ($action === 'set_active') {
            $world = $this->world($server, (string) ($input['path'] ?? ''));
            $payload += ['path' => $world['path']];
        } elseif ($action === 'download') {
            $world = $this->world($server, (string) ($input['path'] ?? ''));
            $payload += ['path' => $world['path']];
        } elseif ($action === 'upload') {
            $url = (string) ($input['url'] ?? '');
            UrlPolicy::assertHttps($url, $this->versions->allowedHosts(), true);
            $requestedPath = trim((string) ($input['path'] ?? ''));
            $targetPath = $requestedPath !== ''
                ? $this->world($server, $requestedPath, false)['path']
                : ServerPath::join('/', $this->name((string) ($input['name'] ?? '')));
            $this->assertUploadTarget($server, $targetPath);
            $payload += [
                'url' => $url,
                'path' => $targetPath,
                'overwrite' => (bool) ($input['overwrite'] ?? false),
                'file_name' => $this->name((string) ($input['file_name'] ?? basename((string) parse_url($url, PHP_URL_PATH)))),
            ];
            if ($payload['overwrite'] && ! ServerFiles::for($server)->exists($payload['path'])) {
                $payload['overwrite'] = false;
            }
        } else {
            $world = $this->world($server, (string) ($input['path'] ?? ''));
            $payload += ['path' => $world['path'], 'name' => $world['name']];
            if (in_array($action, ['duplicate', 'rename'], true)) {
                $newName = $this->name((string) ($input['new_name'] ?? ''));
                $payload += ['new_name' => $newName, 'new_path' => ServerPath::join('/', $newName), 'set_active' => (bool) ($input['set_active'] ?? false)];
                if (ServerFiles::for($server)->exists($payload['new_path'])) {
                    throw new InvalidArgumentException('The destination world already exists; no files were overwritten.');
                }
            }
            if (in_array($action, ['delete', 'reset'], true)) {
                $confirmation = (string) ($input['confirmation'] ?? '');
                $expected = ($action === 'delete' ? 'DELETE ' : 'RESET ').$world['name'];
                if (! hash_equals($expected, $confirmation)) {
                    throw new InvalidArgumentException('Type '.$expected.' to confirm this world operation.');
                }
                $payload['confirmation_verified'] = true;
            }
        }

        return $this->tasks->start($server, 'world_manager', $payload, $actor, $key);
    }

    public function execute(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! $task->server instanceof Server) {
            return;
        }
        $server = $task->server;
        $payload = $task->payload ?? [];
        $action = (string) ($payload['action'] ?? '');
        $files = ServerFiles::for($server);

        if ($action === 'create') {
            $this->assertOffline($server);
            $this->name((string) ($payload['name'] ?? ''));
            if ($files->exists($payload['path'])) {
                throw new InvalidArgumentException('The world destination appeared after the task was queued.');
            }
            $files->ensureDirectory($payload['path'], $task->requestedBy);
            try {
                $this->markWorld($files, $payload['path'], $task->requestedBy);
                if ($payload['active'] ?? false) {
                    $this->setActiveLevel($server, $payload['path'], $task->requestedBy);
                }
            } catch (Throwable $exception) {
                try { $files->delete($payload['path'], $task->requestedBy); } catch (Throwable) { }
                throw $exception;
            }
            $this->tasks->complete($task, ['path' => $payload['path']], 'World folder created.');

            return;
        }
        if ($action === 'set_active') {
            $this->assertOffline($server);
            $this->world($server, (string) $payload['path']);
            $this->setActiveLevel($server, $payload['path'], $task->requestedBy);
            $this->tasks->complete($task, ['path' => $payload['path']], 'Active world updated.');

            return;
        }
        if ($action === 'download') {
            $this->assertOffline($server);
            $this->export($task, $payload['path']);

            return;
        }
        if ($action === 'upload') {
            $this->assertOffline($server);
            $this->beginUpload($task, $payload);

            return;
        }

        $this->assertOffline($server);
        $backup = ServerBackup::for($server)->create('world-'.$task->id.'-'.now()->format('Ymd-His'), $task->requestedBy);
        $this->tasks->updatePayload($task, ['backup_path' => $backup['path']]);
        $this->tasks->progress($task, 20, 'World rollback archive created.');
        $operation = [];
        switch ($action) {
            case 'duplicate':
                $operation = $this->duplicate($task, $payload);
                break;
            case 'rename':
                $operation = $this->rename($task, $payload);
                break;
            case 'delete':
                $operation = $this->delete($task, $payload);
                break;
            case 'reset':
                $operation = $this->reset($task, $payload);
                break;
            default:
                throw new InvalidArgumentException('Unknown queued world action.');
        }
        $this->tasks->complete($task, [
            ...$operation,
            'backup' => $backup,
            'path' => $payload['new_path'] ?? $payload['path'],
        ], 'World operation completed; rollback archive retained.');
    }

    public function reconcile(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! is_string($task->wings_identifier) || $task->wings_identifier === '' || ! $task->server instanceof Server) {
            return;
        }
        $server = $task->server;
        $wings = WingsDownloadClient::forServer($server);
        $active = $wings->activeDownloads();
        if (isset($active[$task->wings_identifier])) {
            $this->tasks->progress($task, 20 + ($active[$task->wings_identifier]['progress'] * 60), 'Uploading the world archive.');

            return;
        }
        $payload = $task->payload ?? [];
        $staged = ServerPath::join((string) ($payload['stage_path'] ?? self::STAGING.'/'.$task->uuid), (string) ($payload['file_name'] ?? ''));
        $entry = ServerFiles::for($server)->find($staged);
        if ($entry === null || ($task->expected_size !== null && (int) $entry['size'] !== (int) $task->expected_size)) {
            $this->tasks->fail($task, 'The world upload did not complete with the expected size; no world files were changed.');

            return;
        }
        $this->tasks->progress($task, 85, 'Inspecting the world archive.');
        $files = ServerFiles::for($server);
        $bytes = $files->read($staged, 256 * 1024 * 1024);
        if ($this->isZipArchive($bytes)) {
            $inspection = ArchiveSecurity::inspect($bytes);
        } elseif ($this->isTarArchive($bytes)) {
            $inspection = ArchiveSecurity::inspectTar($bytes);
        } else {
            throw new InvalidArgumentException('World uploads must be ZIP, TAR, or TAR.GZ archives.');
        }
        $this->tasks->progress($task, 92, 'Extracting validated world files into staging.');
        $installed = $this->installUpload($task, $payload, $bytes, $inspection, $staged);
        $this->tasks->complete($task, $installed, 'World archive uploaded and extracted after a staged swap.');
    }

    /** @return array{path:string,backup:array<string,mixed>|null,retained:list<string>} */
    private function installUpload(MinecraftTask $task, array $payload, string $bytes, array $inspection, string $stagedArchive): array
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $target = ServerPath::assertAllowed($server, (string) ($payload['path'] ?? ''));
        $this->assertUploadTarget($server, $target);
        $targetEntry = $files->find($target);
        $overwrite = (bool) ($payload['overwrite'] ?? false);
        if ($targetEntry !== null && ($targetEntry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The world destination is a symbolic link; no files were changed.');
        }
        if ($targetEntry !== null && ! ($targetEntry['directory'] ?? false)) {
            throw new InvalidArgumentException('The world destination must be a directory, not a file.');
        }
        if ($targetEntry !== null && ! $overwrite && $files->list($target) !== []) {
            throw new InvalidArgumentException('The destination world is not empty; choose overwrite only after reviewing a backup.');
        }

        $working = self::STAGING.'/'.$task->uuid.'/upload-'.bin2hex(random_bytes(6));
        $stage = $working.'/tree';
        $previous = $working.'/previous';
        if ($files->exists($working) && $files->list($working) !== []) {
            throw new InvalidArgumentException('The world upload staging directory is not empty; retry with a new task.');
        }
        $files->ensureDirectory($stage, $task->requestedBy);
        if ($this->isZipArchive($bytes)) {
            $options = ['allow_extension_target' => true, 'require_prefix' => true];
            $prefix = $this->worldArchivePrefix($inspection['entries'] ?? []);
            if ($prefix !== null) {
                $options['strip_prefix'] = $prefix;
            }
            $written = ArchiveSecurity::extract($bytes, $files, $stage, $task->requestedBy, false, false, $options);
            if ($written === []) {
                throw new InvalidArgumentException('The world archive did not contain any files after validating its layout.');
            }
        } else {
            if (! $this->isTarArchive($bytes)) {
                throw new InvalidArgumentException('World uploads must be ZIP, TAR, or TAR.GZ archives.');
            }
            // Wings handles tar decompression inside its confined filesystem.
            // Inspect the resulting tree before the destination is touched.
            $files->decompressInto($stagedArchive, $stage, $task->requestedBy);
            $stageEntries = $files->list($stage);
            if ($stageEntries === []) {
                throw new InvalidArgumentException('The world archive did not contain any files.');
            }
            if (count($stageEntries) === 1 && ($stageEntries[0]['directory'] ?? false)
                && ! ($stageEntries[0]['symlink'] ?? false)
                && $files->find($stageEntries[0]['path'].'/level.dat') !== null) {
                // A single world root is the directory to swap, not an extra
                // nested folder beneath the requested destination.
                $stage = $stageEntries[0]['path'];
            }
        }
        foreach ($files->walk($stage, 20000, 32) as $entry) {
            $path = (string) ($entry['path'] ?? '');
            $relative = ltrim(substr($path, strlen($stage)), '/');
            if (($entry['symlink'] ?? false) || $relative === 'minecraft-tools'
                || str_starts_with($relative, 'minecraft-tools/')) {
                throw new InvalidArgumentException('The world archive contains an unsafe link or reserved path.');
            }
        }
        if ($files->find($stage.'/level.dat') === null) {
            $this->markWorld($files, $stage, $task->requestedBy);
        }

        $backup = null;
        if ($targetEntry !== null && $overwrite) {
            $backup = ServerBackup::for($server)->create('world-before-upload-'.$task->id, $task->requestedBy);
            $this->tasks->updatePayload($task, ['backup_path' => $backup['path']]);
        }
        $movedPrevious = false;
        $movedStage = false;
        try {
            if ($targetEntry !== null) {
                $movedPrevious = true;
                $files->rename($target, $previous, $task->requestedBy);
            }
            $files->ensureDirectory(dirname($target), $task->requestedBy);
            $movedStage = true;
            $files->rename($stage, $target, $task->requestedBy);
        } catch (Throwable $exception) {
            // Inspect both endpoints before changing anything. In particular,
            // restoring the previous world must not hide a stage that vanished
            // at both paths while the old world was quarantined.
            $targetExists = $files->exists($target);
            $previousExists = $files->exists($previous);
            $stageExists = $files->exists($stage);
            $rollbackIncomplete = MoveRollback::worldSwapRollbackIncomplete(
                $movedPrevious,
                $movedStage,
                $targetExists,
                $previousExists,
                $stageExists,
            );

            if ($movedStage && !$stageExists && $targetExists) {
                try {
                    $files->rename($target, $stage, $task->requestedBy);
                    if (! $files->exists($stage) || $files->exists($target)) {
                        $rollbackIncomplete = true;
                    }
                } catch (Throwable) { $rollbackIncomplete = true; }
            }
            if ($movedPrevious && $previousExists && ! $files->exists($target)) {
                try {
                    $files->rename($previous, $target, $task->requestedBy);
                    if (! $files->exists($target) || $files->exists($previous)) {
                        $rollbackIncomplete = true;
                    }
                } catch (Throwable) { $rollbackIncomplete = true; }
            }
            if ($rollbackIncomplete) {
                throw new InvalidArgumentException('The world swap failed and automatic rollback was incomplete. Inspect the retained safety backup and incoming directory.', 0, $exception);
            }
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }
            throw new InvalidArgumentException('The world upload could not be swapped safely; the previous world was restored where possible.', 0, $exception);
        }

        $retained = [];
        if ($movedPrevious) {
            try {
                $files->delete($previous, $task->requestedBy);
            } catch (Throwable) {
                $retained[] = $previous;
            }
        }

        return ['path' => $target, 'backup' => $backup, 'retained' => $retained];
    }

    private function isZipArchive(string $bytes): bool
    {
        return str_starts_with($bytes, "PK\x03\x04") || str_starts_with($bytes, "PK\x05\x06")
            || str_starts_with($bytes, "PK\x07\x08");
    }

    private function isTarArchive(string $bytes): bool
    {
        return str_starts_with($bytes, "\x1f\x8b") || (strlen($bytes) >= 262 && substr($bytes, 257, 5) === 'ustar');
    }

    /** @param list<array<string,mixed>> $entries */
    private function worldArchivePrefix(array $entries): ?string
    {
        $roots = [];
        $hasLevel = false;
        foreach ($entries as $entry) {
            $name = (string) ($entry['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $roots[explode('/', $name)[0]] = true;
            if (! ($entry['directory'] ?? false) && str_ends_with($name, '/level.dat')) {
                $hasLevel = true;
            }
        }
        if (count($roots) !== 1 || ! $hasLevel) {
            return null;
        }

        return (string) array_key_first($roots);
    }

    private function markWorld(ServerFiles $files, string $path, ?User $actor): void
    {
        $marker = $path.'/'.self::WORLD_MARKER;
        if (! $files->exists($marker)) {
            $files->write($marker, "{\"managed\":true}\n", $actor);
        }
    }

    private function beginUpload(MinecraftTask $task, array $payload): void
    {
        $server = $task->server;
        $url = (string) ($payload['url'] ?? '');
        // The URL is kept only in the request payload until this point. Resolve
        // it again and store the final URL in the encrypted task column.
        $resolver = $this->resolver ?? new DownloadUrlResolver();
        $resolved = $resolver->resolve($url, $this->versions->allowedHosts(), fileName: $payload['file_name'], probe: true, allowExternalSource: false);
        if ($resolved->size === null || $resolved->size < 1) {
            throw new InvalidArgumentException('The world upload did not provide a verifiable Content-Length.');
        }
        $fileName = ServerPath::name($resolved->fileName ?? $payload['file_name']);
        $stage = self::STAGING.'/'.$task->uuid;
        ServerFiles::for($server)->ensureDirectory($stage, $task->requestedBy);
        if (! $this->tasks->attachDownload($task, $resolved->url, $resolved->size, [
            'stage_path' => $stage, 'file_name' => $fileName,
        ])) {
            return;
        }
        $wings = WingsDownloadClient::forServer($server);
        $identifier = $wings->pull($resolved->url, $stage, $fileName);
        $token = Str::uuid()->toString();
        if (! $this->tasks->attachWings($task, $identifier, $token)) {
            $wings->cancel($identifier);

            return;
        }
        try {
            dispatch(new ReconcileMinecraftTask((int) $task->id, $token))->delay(now()->addSeconds(5))->afterCommit();
        } catch (Throwable $exception) {
            $wings->cancel($identifier);
            $this->tasks->fail($task, 'The world upload started but progress polling could not be queued; inspect staging before retrying.');
        }
    }

    private function export(MinecraftTask $task, string $worldPath): void
    {
        $server = $task->server;
        $world = $this->world($server, $worldPath);
        $files = ServerFiles::for($server);
        $paths = $this->worldPaths($files, $world['path']);
        $archive = $files->compress($paths, $task->requestedBy);
        $files->ensureDirectory(self::EXPORTS, $task->requestedBy);
        $name = $task->id.'-'.ServerPath::name($world['name']).'.tar.gz';
        $destination = ServerPath::join(self::EXPORTS, $name);
        $files->rename('/'.ServerPath::name((string) $archive['name']), $destination, $task->requestedBy);
        $this->tasks->updatePayload($task, ['archive_path' => $destination]);
        $this->tasks->complete($task, ['path' => $destination, 'world' => $world['name']], 'World archive ready to download.');
    }

    /** @return array{retained:list<string>} */
    private function duplicate(MinecraftTask $task, array $payload): array
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $source = ServerPath::assertAllowed($server, (string) $payload['path']);
        $target = ServerPath::assertAllowed($server, (string) $payload['new_path']);
        $this->assertDistinctWorldPaths($source, $target);
        $paths = $this->worldPaths($files, $source);
        $destinations = [];
        foreach ($paths as $path) {
            $destination = ServerPath::normalize($target.$this->pathSuffix($source, $path));
            if ($files->exists($destination)) {
                throw new InvalidArgumentException('A duplicate destination already exists; no files were overwritten.');
            }
            $destinations[] = $destination;
        }
        try {
            foreach ($paths as $index => $path) {
                $this->copyTree($files, $path, $destinations[$index], $task);
            }
            if ($payload['set_active'] ?? false) {
                $this->setActiveLevel($server, $target, $task->requestedBy);
            }
        } catch (Throwable $exception) {
            $cleanupErrors = [];
            foreach ($destinations as $destination) {
                if (! $files->exists($destination)) {
                    continue;
                }
                try { $files->delete($destination, $task->requestedBy); } catch (Throwable) { $cleanupErrors[] = $destination; }
            }
            if ($cleanupErrors !== []) {
                throw new InvalidArgumentException('World duplication failed and some partial destinations could not be removed; inspect the incoming files and rollback archive.', 0, $exception);
            }
            throw $exception;
        }

        return ['retained' => []];
    }

    private function copyTree(ServerFiles $files, string $source, string $destination, MinecraftTask $task): void
    {
        if ($files->exists($destination)) {
            throw new InvalidArgumentException('A duplicate destination already exists; no files were overwritten.');
        }
        $entry = $files->find($source);
        if ($entry === null || ($entry['symlink'] ?? false)) {
            throw new InvalidArgumentException('A world source is missing or is a symbolic link.');
        }
        if (($entry['directory'] ?? false)) {
            $files->ensureDirectory($destination, $task->requestedBy);
            foreach ($files->list($source) as $child) {
                $this->copyTree($files, $child['path'], ServerPath::normalize($destination.'/'.(string) $child['name']), $task);
            }

            return;
        }
        $files->ensureDirectory(dirname($destination), $task->requestedBy);
        $copied = $files->copy($source, $task->requestedBy);
        try {
            $files->rename($copied, $destination, $task->requestedBy);
        } catch (Throwable $exception) {
            try { $files->delete($copied, $task->requestedBy); } catch (Throwable) { }
            throw $exception;
        }
    }

    /** @return array{retained:list<string>} */
    private function rename(MinecraftTask $task, array $payload): array
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $source = ServerPath::assertAllowed($server, (string) $payload['path']);
        $target = ServerPath::assertAllowed($server, (string) $payload['new_path']);
        $this->assertDistinctWorldPaths($source, $target);
        $paths = $this->worldPaths($files, $source);
        $destinations = [];
        foreach ($paths as $path) {
            if (! $files->exists($path)) {
                throw new InvalidArgumentException('A world source is missing; no files were renamed.');
            }
            $destination = ServerPath::normalize($target.$this->pathSuffix($source, $path));
            if ($files->exists($destination)) {
                throw new InvalidArgumentException('A rename destination already exists; no files were overwritten.');
            }
            $destinations[] = $destination;
        }
        $renamed = [];
        try {
            foreach ($paths as $index => $path) {
                $renamed[] = ['from' => $path, 'to' => $destinations[$index]];
                $files->rename($path, $destinations[$index], $task->requestedBy);
            }
            if (($payload['set_active'] ?? false)
                || ($this->activeLevel($server) !== null && $this->isActive($server, $source))) {
                $this->setActiveLevel($server, $target, $task->requestedBy);
            }
        } catch (Throwable $exception) {
            $rollbackErrors = [];
            $exists = fn (string $path): bool => $files->exists($path);
            $rename = function (string $from, string $to) use ($files, $task): void {
                $files->rename($from, $to, $task->requestedBy);
            };
            foreach (array_reverse($renamed) as $entry) {
                $error = MoveRollback::rollbackEntry($entry['from'], $entry['to'], $exists, $rename);
                if ($error !== null) {
                    $rollbackErrors[] = $error;
                }
            }
            if ($rollbackErrors !== []) {
                throw new InvalidArgumentException('World rename failed and automatic rollback was incomplete; inspect the rollback archive and incoming files.', 0, $exception);
            }
            throw $exception;
        }

        return ['retained' => []];
    }

    /** @return array{retained:list<string>} */
    private function delete(MinecraftTask $task, array $payload): array
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $path = ServerPath::assertAllowed($server, (string) $payload['path']);
        if ($this->isActive($server, $path)) {
            throw new InvalidArgumentException('Set another active world before deleting the active world.');
        }
        $quarantine = self::STAGING.'/'.$task->uuid.'/delete-'.bin2hex(random_bytes(6));
        $moved = $this->moveAside($files, $this->worldPaths($files, $path), $quarantine, $task);

        return ['retained' => $this->discardMoved($files, $moved, $quarantine, $task)];
    }

    /** @return array{retained:list<string>} */
    private function reset(MinecraftTask $task, array $payload): array
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $path = ServerPath::assertAllowed($server, (string) $payload['path']);
        $level = $files->find($path.'/level.dat');
        if ($level !== null && (! ($level['file'] ?? false) || ($level['symlink'] ?? false))) {
            throw new InvalidArgumentException('The world level.dat is not a regular file; reset was refused.');
        }
        $levelBytes = $level !== null ? $files->read($level['path'], 64 * 1024 * 1024) : null;
        $quarantine = self::STAGING.'/'.$task->uuid.'/reset-'.bin2hex(random_bytes(6));
        $moved = $this->moveAside($files, $this->worldPaths($files, $path), $quarantine, $task);
        try {
            $files->ensureDirectory($path, $task->requestedBy);
            if ($levelBytes !== null) {
                $files->write($path.'/level.dat', $levelBytes, $task->requestedBy);
            }
            $this->markWorld($files, $path, $task->requestedBy);
        } catch (Throwable $exception) {
            $cleanupErrors = [];
            try {
                if ($files->exists($path)) {
                    $files->delete($path, $task->requestedBy);
                }
            } catch (Throwable) {
                $cleanupErrors[] = $path;
            }
            $rollbackErrors = $this->restoreMoved($files, $moved, $task);
            if ($cleanupErrors !== [] || $rollbackErrors !== []) {
                throw new InvalidArgumentException('World reset failed and automatic rollback was incomplete; inspect the rollback archive and incoming directory.', 0, $exception);
            }
            throw $exception;
        }

        return ['retained' => $this->discardMoved($files, $moved, $quarantine, $task)];
    }

    /** @param list<string> $paths @return list<array{from:string,to:string}> */
    private function moveAside(ServerFiles $files, array $paths, string $quarantine, MinecraftTask $task): array
    {
        $moved = [];
        try {
            $files->ensureDirectory($quarantine, $task->requestedBy);
            foreach (array_values($paths) as $index => $path) {
                $destination = $quarantine.'/'.$index.'-'.basename($path);
                if ($files->exists($destination)) {
                    throw new InvalidArgumentException('A world quarantine destination already exists.');
                }
                $moved[] = ['from' => $path, 'to' => $destination];
                $files->rename($path, $destination, $task->requestedBy);
            }
        } catch (Throwable $exception) {
            $errors = $this->restoreMoved($files, $moved, $task);
            if ($errors !== []) {
                throw new InvalidArgumentException('The world could not be moved aside and automatic rollback was incomplete; inspect the rollback archive.', 0, $exception);
            }
            throw $exception;
        }

        return $moved;
    }

    /** @param list<array{from:string,to:string}> $moved @return list<string> */
    private function restoreMoved(ServerFiles $files, array $moved, MinecraftTask $task): array
    {
        $errors = [];
        $exists = fn (string $path): bool => $files->exists($path);
        $rename = function (string $from, string $to) use ($files, $task): void {
            $files->rename($from, $to, $task->requestedBy);
        };
        foreach (array_reverse($moved) as $entry) {
            $error = MoveRollback::rollbackEntry($entry['from'], $entry['to'], $exists, $rename);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /** @param list<array{from:string,to:string}> $moved @return list<string> */
    private function discardMoved(ServerFiles $files, array $moved, string $quarantine, MinecraftTask $task): array
    {
        $retained = [];
        foreach ($moved as $entry) {
            try {
                $files->delete($entry['to'], $task->requestedBy);
            } catch (Throwable) {
                $retained[] = $entry['to'];
            }
        }
        try {
            if ($files->exists($quarantine) && $files->list($quarantine) === []) {
                $files->delete($quarantine, $task->requestedBy);
            }
        } catch (Throwable) {
            $retained[] = $quarantine;
        }

        return $retained;
    }

    private function assertDistinctWorldPaths(string $source, string $target): void
    {
        if ($source === $target || str_starts_with($target, $source.'/') || str_starts_with($source, $target.'/')) {
            throw new InvalidArgumentException('The source and destination worlds must be separate directories.');
        }
    }

    /** @return list<string> */
    private function worldPaths(ServerFiles $files, string $primary): array
    {
        $paths = [$primary];
        foreach ($this->dimensionPaths($files, $primary) as $dimension) {
            if (! str_starts_with($dimension, $primary.'/')) {
                $paths[] = $dimension;
            }
        }

        return array_values(array_unique($paths));
    }

    /** @return list<string> */
    private function dimensionPaths(ServerFiles $files, string $primary): array
    {
        $candidates = [
            $primary.'_nether', $primary.'_the_end',
            $primary.'/DIM-1', $primary.'/DIM1',
            $primary.'/dimensions/the_nether', $primary.'/dimensions/the_end',
        ];

        return array_values(array_filter($candidates, fn (string $path): bool => $files->exists($path)));
    }

    private function pathSuffix(string $primary, string $path): string
    {
        if ($path === $primary) {
            return '';
        }
        if (str_starts_with($path, $primary)) {
            return mb_substr($path, mb_strlen($primary));
        }

        return '_'.basename($path);
    }

    /** @return array<string, mixed> */
    private function world(Server $server, string $path, bool $required = true): ?array
    {
        $path = ServerPath::assertAllowed($server, $path);
        foreach ($this->list($server) as $world) {
            if ($world['path'] === $path || $world['name'] === $path || $world['name'] === basename($path)) {
                return $world;
            }
        }
        if (! $required) {
            return ['path' => $path, 'name' => basename($path)];
        }
        throw new InvalidArgumentException('The requested world was not found in a supported layout.');
    }

    private function assertUploadTarget(Server $server, string $path): void
    {
        $path = ServerPath::assertAllowed($server, $path);
        $first = trim((string) explode('/', ltrim($path, '/'))[0], ' ');
        if ($path === '/' || in_array(mb_strtolower($first), ['minecraft-tools', 'plugins', 'mods', 'config', 'logs', 'cache', 'libraries', 'server.properties'], true)) {
            throw new InvalidArgumentException('Choose a world destination rather than the server root or a reserved server directory.');
        }
    }

    private function name(string $name): string
    {
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..' || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,100}$/D', $name)) {
            throw new InvalidArgumentException('World names may contain letters, numbers, dots, spaces, underscores, and hyphens.');
        }
        if (in_array(mb_strtolower($name), ['minecraft-tools', 'plugins', 'mods', 'config', 'logs', 'cache', 'libraries', 'server.properties'], true)) {
            throw new InvalidArgumentException('This world name is reserved by the server or extension.');
        }

        return $name;
    }

    private function activeLevel(Server $server): ?string
    {
        $path = '/server.properties';
        if (! ServerFiles::for($server)->exists($path)) {
            return null;
        }
        foreach (preg_split('/\R/', ServerFiles::for($server)->read($path, 1024 * 1024)) ?: [] as $line) {
            if (str_starts_with($line, 'level-name=')) {
                $value = trim(mb_substr($line, mb_strlen('level-name=')));

                return $value !== '' ? $value : null;
            }
        }

        return null;
    }

    private function setActiveLevel(Server $server, string $path, ?User $actor = null): void
    {
        $path = ServerPath::assertAllowed($server, $path);
        $relative = ServerPath::relative($path);
        if ($relative === '') {
            throw new InvalidArgumentException('The server root cannot be selected as the active world.');
        }
        $file = '/server.properties';
        $files = ServerFiles::for($server);
        $original = $files->find($file);
        if ($original !== null && (! ($original['file'] ?? false) || ($original['symlink'] ?? false))) {
            throw new InvalidArgumentException('server.properties is not a regular file; the active world was not changed.');
        }
        $contents = $original !== null ? $files->read($file, 1024 * 1024) : '';
        $line = 'level-name='.$relative;
        if (preg_match('/^level-name=[^\r\n]*/m', $contents) === 1) {
            $contents = preg_replace('/^level-name=[^\r\n]*/m', $line, $contents, 1) ?? $contents;
        } else {
            $contents = rtrim($contents).($contents === '' ? '' : "\n").$line."\n";
        }

        $temporary = self::STAGING.'/properties-'.Str::uuid();
        $quarantine = $temporary.'.original';
        $temporaryWritten = false;
        $originalMoved = false;
        try {
            $files->ensureDirectory(dirname($temporary), $actor);
            $files->write($temporary, $contents, $actor);
            $temporaryWritten = true;
            if ($original !== null) {
                $originalMoved = true;
                $files->rename($file, $quarantine, $actor);
            }
            $files->rename($temporary, $file, $actor);
        } catch (Throwable $exception) {
            if ($originalMoved && $files->exists($quarantine) && ! $files->exists($file)) {
                try { $files->rename($quarantine, $file, $actor); } catch (Throwable) { }
            }
            if ($temporaryWritten && $files->exists($temporary)) {
                try { $files->delete($temporary, $actor); } catch (Throwable) { }
            }
            throw $exception;
        }
        if ($originalMoved && $files->exists($quarantine)) {
            try { $files->delete($quarantine, $actor); } catch (Throwable) { }
        }
    }

    private function isActive(Server $server, string $path): bool
    {
        $active = $this->activeLevel($server);

        return $active !== null && ($active === ServerPath::relative($path) || $active === basename($path));
    }

    private function assertOffline(Server $server): void
    {
        $details = Daemon::server($server)->details();
        $state = (string) ($details['state'] ?? $details['data']['state'] ?? '');
        if (! in_array($state, ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Stop the server and confirm its offline state before changing world files.');
        }
    }
}
