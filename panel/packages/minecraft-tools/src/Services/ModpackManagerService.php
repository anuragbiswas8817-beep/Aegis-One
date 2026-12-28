<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use InvalidArgumentException;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Provider\ProviderManager;
use AegisOneExtensions\MinecraftTools\Support\ArchiveSecurity;
use AegisOneExtensions\MinecraftTools\Support\SecureDownload;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

/** Reviewed modpack download, filtering, dependency verification, and installation. */
final class ModpackManagerService implements TaskHandler
{
    private const int MAX_ARCHIVE_BYTES = 256 * 1024 * 1024;
    private const int MAX_DEPENDENCY_BYTES = 64 * 1024 * 1024;
    private const int MAX_DEPENDENCIES = 500;
    private const int MAX_DEPENDENCY_TOTAL = 256 * 1024 * 1024;
    private const array PROVIDER_HOSTS = [
        'cdn.modrinth.com', 'api.modrinth.com', 'api.curseforge.com', 'www.curseforge.com',
        'edge.forgecdn.net', 'mediafilez.forgecdn.net', 'media.forgecdn.net',
    ];

    public function __construct(
        private readonly MinecraftTaskService $tasks,
        private readonly ProviderManager $providers,
        private readonly VersionManagerService $versions,
        private readonly ?SecureDownload $downloads = null,
    ) {}

    /** @return array<string,mixed> */
    public function review(Server $server, array $input): array
    {
        return $this->prepare($input)['review'];
    }

    /** @return array<string,mixed> */
    public function start(Server $server, array $input, ?User $actor = null): MinecraftTask
    {
        $this->assertOffline($server);
        $prepared = $this->prepare($input);
        $review = $prepared['review'];
        $confirmation = (string) ($input['confirmation'] ?? '');
        if ($confirmation === '' || ! hash_equals($review['confirmation'], $confirmation)) {
            throw new InvalidArgumentException('Review the modpack and submit its exact confirmation hash before installing.');
        }
        $payload = $prepared['payload'];
        $payload += [
            'review_hash' => $review['confirmation'],
            'archive_sha256' => $prepared['archive_sha256'],
            'archive_name' => $prepared['archive_name'],
            'dependency_directory' => $input['dependency_directory'] ?? 'mods',
            'overwrite' => (bool) ($input['overwrite'] ?? false),
            'backup_required' => true,
        ];
        if (! in_array($payload['dependency_directory'], ['mods', 'plugins'], true)) {
            throw new InvalidArgumentException('Dependencies must be installed into mods or plugins.');
        }
        if ($payload['overwrite'] && (string) ($input['overwrite_confirmation'] ?? '') !== 'OVERWRITE') {
            throw new InvalidArgumentException('Type OVERWRITE to confirm replacing existing modpack files.');
        }

        return $this->tasks->start(
            $server,
            'modpack_manager',
            $payload,
            $actor,
            'modpack:'.$review['confirmation'],
            $prepared['download_url'],
            $prepared['expected_size'],
        );
    }

    public function execute(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! $task->server instanceof Server) {
            return;
        }
        $server = $task->server;
        $this->assertOffline($server);
        $payload = $task->payload ?? [];
        if (($payload['backup_required'] ?? false) !== true || ($payload['review_hash'] ?? '') === '') {
            throw new InvalidArgumentException('The queued modpack did not contain a reviewed backup plan.');
        }
        $url = $task->download_url;
        if (! is_string($url) || $url === '') {
            throw new InvalidArgumentException('The reviewed modpack download is no longer available; review it again.');
        }
        $download = $this->downloader()->bytes(
            $url,
            $this->hosts(),
            $task->expected_size === null ? null : (int) $task->expected_size,
            [['algorithm' => 'sha256', 'value' => (string) ($payload['archive_sha256'] ?? '')]],
            (string) ($payload['archive_name'] ?? 'modpack.zip'),
            self::MAX_ARCHIVE_BYTES,
        );
        $filtered = ArchiveSecurity::filterModpack($download['bytes']);
        $dependencies = $this->downloadDependencies($filtered['dependencies'], $payload);
        $files = ServerFiles::for($server);
        $overwrite = (bool) ($payload['overwrite'] ?? false);

        // No server file is changed until the archive and every dependency have
        // been downloaded, inspected, and hash-verified.
        foreach ($dependencies as $dependency) {
            $this->assertDestination($files, $dependency['path'], $overwrite);
        }
        $backup = ServerBackup::for($server)->create('modpack-'.$task->id.'-'.now()->format('Ymd-His'), $task->requestedBy);
        $this->tasks->updatePayload($task, ['backup_path' => $backup['path']]);
        $this->tasks->progress($task, 75, 'Installing validated modpack overrides.');
        ArchiveSecurity::extract(
            $filtered['bytes'],
            $files,
            '/',
            $task->requestedBy,
            $overwrite,
            true,
            ['exclude' => ['manifest.json'], 'strip_prefix' => 'overrides', 'allow_empty' => true],
        );
        foreach ($dependencies as $dependency) {
            $files->ensureDirectory(dirname($dependency['path']), $task->requestedBy);
            $files->write($dependency['path'], $dependency['bytes'], $task->requestedBy);
        }
        $this->tasks->complete($task, [
            'name' => $filtered['manifest']['name'] ?? $payload['archive_name'],
            'dependencies' => count($dependencies),
            'removed_client_files' => count($filtered['removed']),
            'backup' => $backup,
        ], 'Modpack installed after archive and dependency verification; rollback archive retained.');
    }

    public function reconcile(MinecraftTask $task): void
    {
        // Modpack downloads are bounded queue jobs; no Wings pull is left running.
    }

    /** @return array{review:array<string,mixed>,payload:array<string,mixed>,download_url:string,expected_size:int,archive_sha256:string,archive_name:string} */
    private function prepare(array $input): array
    {
        $dependencyDirectory = (string) ($input['dependency_directory'] ?? 'mods');
        if (! in_array($dependencyDirectory, ['mods', 'plugins'], true)) {
            throw new InvalidArgumentException('Dependencies must be installed into mods or plugins.');
        }
        $url = trim((string) ($input['url'] ?? ''));
        $provider = trim((string) ($input['provider'] ?? ''));
        if (($url !== '') === ($provider !== '')) {
            throw new InvalidArgumentException('Choose either a modpack URL or a provider release.');
        }
        $source = [];
        if ($url !== '') {
            UrlPolicy::assertHttps($url, $this->hosts(), true);
            $download = $this->downloader()->bytes($url, $this->hosts(), null, [], $this->urlName($url), self::MAX_ARCHIVE_BYTES);
            $source = ['type' => 'url'];
        } else {
            if (! in_array($provider, ['modrinth', 'curseforge'], true)) {
                throw new InvalidArgumentException('Modpacks are available from Modrinth and CurseForge.');
            }
            $project = trim((string) ($input['project'] ?? ''));
            $version = trim((string) ($input['version'] ?? ''));
            if ($project === '' || $version === '') {
                throw new InvalidArgumentException('A modpack project and version are required.');
            }
            $file = isset($input['file']) ? (string) $input['file'] : null;
            $platform = isset($input['platform']) ? (string) $input['platform'] : null;
            $plan = $this->providers->get($provider)->download($project, $version, $file, $platform);
            $extension = mb_strtolower(pathinfo($plan->file->name, PATHINFO_EXTENSION));
            if (! in_array($extension, ['zip', 'mrpack'], true)) {
                throw new InvalidArgumentException('The selected provider file is not a modpack archive.');
            }
            $download = $this->downloader()->bytes(
                $plan->url,
                $this->hosts(),
                $plan->file->size,
                $plan->file->hashes,
                $plan->file->name,
                self::MAX_ARCHIVE_BYTES,
            );
            $source = [
                'type' => 'provider', 'provider' => $provider, 'project' => $project,
                'version' => $version, 'file' => $file, 'platform' => $platform,
            ];
        }
        $filtered = ArchiveSecurity::filterModpack($download['bytes']);
        $manifest = $filtered['manifest'];
        $archiveHash = hash('sha256', $download['bytes']);
        $archiveName = ServerPath::name($download['name'] ?? 'modpack.zip');
        $dependencies = array_map(fn (array $file): array => $this->dependencySummary($file), $filtered['dependencies']);
        $minecraft = is_array($manifest['minecraft'] ?? null) ? $manifest['minecraft'] : [];
        $loaders = $minecraft['loaders'] ?? $manifest['loaders'] ?? [];
        $review = [
            'name' => $this->text($manifest['name'] ?? $manifest['displayName'] ?? $archiveName, $archiveName),
            'version' => $this->text($manifest['version'] ?? $manifest['versionId'] ?? 'unknown', 'unknown'),
            'minecraft_version' => $this->text($minecraft['version'] ?? $manifest['game_version'] ?? 'unknown', 'unknown'),
            'loaders' => is_array($loaders) ? array_values(array_filter($loaders, 'is_string')) : [],
            'archive_name' => $archiveName,
            'archive_size' => $download['size'],
            'archive_sha256' => $archiveHash,
            'dependencies' => $dependencies,
            'removed_client_files' => $filtered['removed'],
            'source' => $source,
            'backup_required' => true,
            'dependency_directory' => $dependencyDirectory,
            'overwrite' => (bool) ($input['overwrite'] ?? false),
            'overwrite_required' => false,
        ];
        $review['confirmation'] = hash('sha256', json_encode([
            'archive' => $archiveHash,
            'manifest' => $manifest,
            'removed' => $filtered['removed'],
            'dependency_directory' => $dependencyDirectory,
            'overwrite' => (bool) ($input['overwrite'] ?? false),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return [
            'review' => $review,
            'payload' => ['source' => $source],
            'download_url' => $download['url'],
            'expected_size' => $download['size'],
            'archive_sha256' => $archiveHash,
            'archive_name' => $archiveName,
        ];
    }

    /** @return list<array{path:string,bytes:string}> */
    private function downloadDependencies(array $files, array $payload): array
    {
        if (count($files) > self::MAX_DEPENDENCIES) {
            throw new InvalidArgumentException('The modpack has too many dependencies.');
        }
        $result = [];
        $seen = [];
        $total = 0;
        foreach ($files as $file) {
            $resolved = $this->resolveDependency($file, $payload);
            $download = $this->downloader()->bytes(
                $resolved['url'],
                $this->hosts(),
                $resolved['size'],
                $resolved['hashes'],
                $resolved['name'],
                self::MAX_DEPENDENCY_BYTES,
            );
            $total += $download['size'];
            if ($total > self::MAX_DEPENDENCY_TOTAL) {
                throw new InvalidArgumentException('The modpack dependencies exceed the safe download limit.');
            }
            $path = $this->dependencyPath($file, $resolved['name'], (string) ($payload['dependency_directory'] ?? 'mods'));
            $key = mb_strtolower($path);
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('The modpack contains duplicate dependency destinations.');
            }
            $seen[$key] = true;
            $result[] = ['path' => $path, 'bytes' => $download['bytes']];
        }

        return $result;
    }

    /** @return array{url:string,size:?int,hashes:list<array{algorithm:string,value:string}>,name:string} */
    private function resolveDependency(array $file, array $payload): array
    {
        $hashes = ArchiveSecurity::hashes($file);
        $size = isset($file['size']) && is_numeric($file['size']) ? (int) $file['size'] : null;
        $name = is_string($file['path'] ?? null) ? basename($file['path']) : '';
        $url = null;
        foreach ($file['downloads'] ?? [] as $download) {
            if (is_array($download) && is_string($download['url'] ?? null) && $download['url'] !== '') {
                $url = $download['url'];
                $size ??= isset($download['size']) && is_numeric($download['size']) ? (int) $download['size'] : null;
                break;
            }
        }
        if ($url === null && is_numeric($file['projectID'] ?? null) && is_numeric($file['fileID'] ?? null)) {
            $plan = $this->providers->get('curseforge')->download((string) $file['projectID'], (string) $file['fileID']);
            $url = $plan->url;
            $size ??= $plan->file->size;
            $name = $plan->file->name;
            $hashes = $plan->file->hashes !== [] ? $plan->file->hashes : $hashes;
        }
        if ($url === null) {
            throw new InvalidArgumentException('A modpack dependency has no verifiable download; review the manifest or use a complete provider release.');
        }
        if ($hashes === []) {
            throw new InvalidArgumentException('A modpack dependency has no cryptographic hash; refusing an unverified download.');
        }
        $name = ServerPath::name($name !== '' ? $name : basename((string) parse_url($url, PHP_URL_PATH)));

        return ['url' => $url, 'size' => $size, 'hashes' => $hashes, 'name' => $name];
    }

    private function dependencyPath(array $file, string $fallbackName, string $directory): string
    {
        if (! in_array($directory, ['mods', 'plugins'], true)) {
            throw new InvalidArgumentException('Dependencies must be installed into mods or plugins.');
        }
        $relative = is_string($file['path'] ?? null) && $file['path'] !== ''
            ? $file['path'] : $fallbackName;
        if ($relative === '' || str_starts_with($relative, '/') || str_contains($relative, '\\')) {
            throw new InvalidArgumentException('A modpack dependency has an unsafe destination.');
        }
        // Validate the complete relative path before reducing it to a filename.
        // This rejects traversal instead of silently turning it into a safe name.
        ServerPath::normalize('/'.$relative);
        $name = ServerPath::name(basename($relative));

        return ServerPath::join('/'.$directory, $name);
    }

    /** @return array<string,mixed> */
    private function dependencySummary(array $file): array
    {
        return [
            'path' => is_string($file['path'] ?? null) ? $file['path'] : null,
            'required' => (bool) ($file['required'] ?? true),
            'size' => isset($file['size']) && is_numeric($file['size']) ? (int) $file['size'] : null,
            'hashes' => ArchiveSecurity::hashes($file),
            'download_available' => ($file['downloads'] ?? []) !== [] || (isset($file['projectID'], $file['fileID'])),
        ];
    }

    private function assertDestination(ServerFiles $files, string $path, bool $overwrite): void
    {
        $entry = $files->find($path);
        if ($entry === null) {
            return;
        }
        if (($entry['symlink'] ?? false) || ($entry['directory'] ?? false) || ! $overwrite) {
            throw new InvalidArgumentException('A modpack destination already exists; review overwrite or choose another server.');
        }
    }

    /** @return list<string> */
    private function hosts(): array
    {
        return array_values(array_unique([...self::PROVIDER_HOSTS, ...$this->versions->allowedHosts()]));
    }

    private function downloader(): SecureDownload
    {
        return $this->downloads ?? new SecureDownload();
    }

    private function text(mixed $value, string $fallback): string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? mb_substr(trim((string) $value), 0, 255) : $fallback;
    }

    private function urlName(string $url): string
    {
        return ServerPath::name(basename((string) parse_url($url, PHP_URL_PATH)) ?: 'modpack.zip');
    }

    private function assertOffline(Server $server): void
    {
        $details = Daemon::server($server)->details();
        $state = (string) ($details['state'] ?? $details['data']['state'] ?? '');
        if (! in_array($state, ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Stop the server and confirm its offline state before installing a modpack.');
        }
    }
}
