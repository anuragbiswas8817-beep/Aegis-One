<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;
use AegisOne\Contracts\Servers\UpdatesServerDockerImage;
use AegisOne\Contracts\Servers\UpdatesServerVariable;
use AegisOne\Models\EggVariable;
use AegisOne\Models\Server;
use AegisOne\Models\ServerVariable;
use AegisOne\Models\User;
use AegisOne\Services\Extensions\ExtensionRepository;
use AegisOne\Services\Extensions\ExtensionSettings;
use AegisOneExtensions\MinecraftTools\Jobs\ReconcileMinecraftTask;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Provider\McJarsClient;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Support\ArchiveSecurity;
use AegisOneExtensions\MinecraftTools\Support\ServerContextDetector;
use AegisOneExtensions\MinecraftTools\Support\ServerFileRestore;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/** MCJars catalog, offline version changes, loader preparation, and rollback. */
final class VersionManagerService implements TaskHandler
{
    private const string STAGING_ROOT = '/minecraft-tools/incoming';
    public const array DEFAULT_HOSTS = [
        'files.mcjars.com', 'mcjars.com', 'fill-data.papermc.io', 'api.papermc.io',
        'repo.papermc.io', 'piston-data.mojang.com', 'piston-meta.mojang.com',
        'launchermeta.mojang.com', 'files.minecraftforge.net', 'maven.minecraftforge.net',
        'maven.neoforged.net', 'meta.fabricmc.net', 'maven.fabricmc.net',
        'maven.quiltmc.org', 'repo.maven.apache.org', 'repo1.maven.org',
        'hub.spigotmc.org', 'api.spongepowered.org', 'repo.spongepowered.org',
    ];

    public function __construct(
        private readonly McJarsClient $mcjars,
        private readonly ServerContextDetector $detector,
        private readonly MinecraftTaskService $tasks,
        private readonly ExtensionRepository $extensions,
        private readonly UpdatesServerVariable $variables,
        private readonly UpdatesServerDockerImage $dockerImages,
    ) {}

    /** @return list<array{id:string,name:string}> */
    public function types(): array
    {
        $allowed = $this->allowedTypes();
        $result = [];
        foreach ($this->mcjars->types() as $id => $name) {
            if (in_array($id, $allowed, true)) {
                $result[] = ['id' => $id, 'name' => $name];
            }
        }

        return $result;
    }

    /** @return list<array<string, mixed>> */
    public function versions(string $type, ?string $minecraftVersion = null, string $channel = 'stable'): array
    {
        $this->assertAllowedType($type);
        $rows = $this->mcjars->versions($type, $minecraftVersion, $channel);
        if ($this->hideExperimental() && $channel !== 'snapshot') {
            $rows = array_values(array_filter($rows, fn (array $row): bool => ! $row['snapshot']));
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function preview(Server $server, string $type, string $version, ?string $minecraftVersion = null, ?string $javaImage = null, bool $wipe = false, bool $includeSnapshots = false): array
    {
        $this->assertAllowedType($type);
        $current = $this->current($server);
        $minecraftVersion ??= $current['minecraft_version'];
        $build = $this->mcjars->find($type, $version, $minecraftVersion);
        if ($build === null) {
            throw new ProviderException('The requested MCJars build was not found.', 404);
        }
        $this->assertBuildVisible($build, $includeSnapshots);
        $javaImage = $this->assertJavaImage($server, $javaImage);
        $variable = $this->jarVariable($server);
        $downgrade = $this->isDowngrade($current['minecraft_version'], $build['minecraft_version']);

        return [
            'current' => $current,
            'build' => [
                'type' => $type,
                'version' => $build['version'],
                'minecraft_version' => $build['minecraft_version'],
                'channel' => $build['channel'],
                'snapshot' => $build['snapshot'],
                'platform' => $build['platform'],
                'date' => $build['date'],
            ],
            'wipe' => $wipe,
            'backup_required' => true,
            'confirmation' => $wipe ? 'WIPE '.$server->name : null,
            'downgrade_warning' => $downgrade ? sprintf('Downgrading from Minecraft %s to %s may break worlds, plugins, and modpacks.', $current['minecraft_version'] ?? 'unknown', $build['minecraft_version']) : null,
            'loader_warning' => in_array($type, ['forge', 'neoforge'], true)
                ? 'The loader archive will be extracted and inspected. If it contains only an installer, run the upstream installer command manually before starting.'
                : null,
            'java' => [
                'selected' => $javaImage,
                'candidates' => $this->javaCandidates($server),
                'current' => $server->image,
            ],
            'jar_variable' => $variable->env_variable,
            'jar_file' => $this->currentJarFile($server, $variable),
        ];
    }

    /** @return array<string, mixed> */
    public function start(Server $server, array $input, ?User $actor = null): MinecraftTask
    {
        $action = (string) ($input['action'] ?? 'install');
        if (! in_array($action, ['install', 'wipe', 'rollback'], true)) {
            throw new InvalidArgumentException('Unknown Version Manager action.');
        }
        if (($input['backup'] ?? true) !== true) {
            throw new InvalidArgumentException('A rollback backup is required for Version Manager changes.');
        }
        $this->assertOffline($server);

        if ($action === 'rollback') {
            $path = (string) ($input['path'] ?? '');
            $backup = ServerBackup::for($server)->find($path);
            $confirmation = (string) ($input['confirmation'] ?? '');
            if (! hash_equals('RESTORE '.$backup['name'], $confirmation)) {
                throw new InvalidArgumentException('Type RESTORE followed by the exact backup name to confirm rollback.');
            }
            $payload = ['action' => 'rollback', 'path' => $backup['path'], 'backup' => true, 'confirmation_verified' => true];
            $key = 'rollback:'.$backup['path'];

            return $this->tasks->start($server, 'version_manager', $payload, $actor, $key);
        }

        if ($action === 'wipe') {
            $confirmation = (string) ($input['confirmation'] ?? '');
            if (! hash_equals('WIPE '.$server->name, $confirmation)) {
                throw new InvalidArgumentException('Type WIPE followed by the exact server name to confirm this wipe.');
            }
            $payload = ['action' => 'wipe', 'backup' => true, 'confirmation_verified' => true];

            return $this->tasks->start($server, 'version_manager', $payload, $actor, 'wipe:'.hash('sha256', $confirmation));
        }

        $type = $this->assertAllowedType((string) ($input['type'] ?? ''));
        $version = trim((string) ($input['version'] ?? ''));
        if ($version === '' || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/D', $version)) {
            throw new InvalidArgumentException('Choose a valid MCJars build.');
        }
        $build = $this->mcjars->find($type, $version, isset($input['minecraft_version']) ? (string) $input['minecraft_version'] : null);
        if ($build === null) {
            throw new ProviderException('The selected MCJars build was not found.', 404);
        }
        $this->assertBuildVisible($build, (bool) ($input['include_snapshots'] ?? false));
        $javaImage = $this->assertJavaImage($server, isset($input['java_image']) ? (string) $input['java_image'] : null);
        $variable = $this->jarVariable($server);
        $payload = [
            'action' => 'install',
            'type' => $type,
            'version' => $build['version'],
            'minecraft_version' => $build['minecraft_version'],
            'java_image' => $javaImage,
            'jar_variable_id' => $variable->id,
            'backup' => true,
        ];
        $key = sprintf('install:%s:%s:%s:%s', $type, $build['version'], $build['minecraft_version'], $javaImage ?? '');

        return $this->tasks->start($server, 'version_manager', $payload, $actor, $key);
    }

    /** @return list<array{path:string,name:string,size:int}> */
    public function backups(Server $server): array
    {
        return ServerBackup::for($server)->list();
    }

    public function execute(MinecraftTask $task): void
    {
        $server = $task->server;
        if (! $server instanceof Server || $task->status !== MinecraftTask::RUNNING) {
            return;
        }
        $payload = $task->payload ?? [];
        $action = (string) ($payload['action'] ?? '');
        $this->assertOffline($server);
        $backup = ServerBackup::for($server)->create('backup-'.$task->id.'-'.now()->format('Ymd-His'), $task->requestedBy);
        $this->tasks->updatePayload($task, ['backup_path' => $backup['path']]);
        $this->tasks->progress($task, 15, 'Rollback archive created; preparing the requested change.');

        if ($action === 'wipe') {
            $retained = $this->deleteServerFiles($server, $task);
            $this->tasks->complete($task, ['backup' => $backup, 'wiped' => true, 'retained' => $retained], 'Server files wiped; rollback archive retained.');

            return;
        }
        if ($action === 'rollback') {
            $path = (string) ($payload['path'] ?? '');
            ServerBackup::for($server)->find($path);
            $working = self::STAGING_ROOT.'/'.$task->uuid.'/rollback';
            $restored = ServerFileRestore::restore(ServerFiles::for($server), $path, $working, $task->requestedBy);
            $this->tasks->complete($task, [
                'backup' => $backup,
                'restored' => $path,
                'entries' => $restored['restored'],
                'retained' => $restored['retained'],
            ], 'Rollback archive restored; a safety archive was also created.');

            return;
        }
        if ($action !== 'install') {
            throw new InvalidArgumentException('The queued Version Manager action is invalid.');
        }

        $type = (string) ($payload['type'] ?? '');
        $version = (string) ($payload['version'] ?? '');
        $minecraft = (string) ($payload['minecraft_version'] ?? '');
        $resolved = $this->mcjars->resolveDownload($type, $version, $this->allowedHosts(), $minecraft ?: null);
        $fileName = ServerPath::name((string) $resolved['file_name']);
        $stage = self::STAGING_ROOT.'/'.$task->uuid;
        $files = ServerFiles::for($server);
        $files->ensureDirectory($stage, $task->requestedBy);
        if (! $this->tasks->attachDownload($task, $resolved['url'], (int) $resolved['size'], [
            'stage_path' => $stage,
            'file_name' => $fileName,
            'type' => $type,
            'version' => $version,
            'minecraft_version' => $minecraft,
            'java_image' => $payload['java_image'] ?? null,
            'jar_variable_id' => $payload['jar_variable_id'] ?? null,
        ])) {
            return;
        }
        $this->tasks->progress($task, 25, 'Starting the verified Wings download.');
        $wings = WingsDownloadClient::forServer($server);
        $identifier = $wings->pull($resolved['url'], $stage, $fileName);
        $token = Str::uuid()->toString();
        if (! $this->tasks->attachWings($task, $identifier, $token)) {
            $wings->cancel($identifier);

            return;
        }
        try {
            dispatch(new ReconcileMinecraftTask((int) $task->id, $token))
                ->delay(now()->addSeconds(5))
                ->afterCommit();
        } catch (Throwable $exception) {
            $wings->cancel($identifier);
            $this->tasks->fail($task, 'The download started but progress polling could not be queued; inspect the staging directory.');
        }
    }

    public function reconcile(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! is_string($task->wings_identifier) || $task->wings_identifier === '') {
            return;
        }
        $server = $task->server;
        if (! $server instanceof Server) {
            return;
        }
        $wings = WingsDownloadClient::forServer($server);
        $active = $wings->activeDownloads();
        if (isset($active[$task->wings_identifier])) {
            $this->tasks->progress($task, 25 + ($active[$task->wings_identifier]['progress'] * 65), 'Downloading the selected server files.');

            return;
        }

        $payload = $task->payload ?? [];
        $staged = ServerPath::join((string) ($payload['stage_path'] ?? self::STAGING_ROOT.'/'.$task->uuid), (string) ($payload['file_name'] ?? ''));
        $entry = ServerFiles::for($server)->find($staged);
        if ($entry === null) {
            $this->tasks->fail($task, 'Wings stopped the download before producing a complete file. Inspect the staging directory and retry.');

            return;
        }
        $expected = $task->expected_size === null ? null : (int) $task->expected_size;
        if ($expected !== null && (int) $entry['size'] !== $expected) {
            $this->tasks->fail($task, 'The downloaded file size does not match the verified provider response; no server files were changed.');

            return;
        }
        $this->tasks->progress($task, 92, 'Download complete; inspecting and installing the files.');
        $this->finalize($task, $entry, $payload);
    }

    /** @return array<string, mixed> */
    private function current(Server $server): array
    {
        $context = $this->detector->detect($server);
        $variable = $this->jarVariable($server);

        return [
            ...$context,
            'name' => $server->name,
            'image' => $server->image,
            'jar_variable' => $variable->env_variable,
            'jar_file' => $this->currentJarFile($server, $variable),
        ];
    }

    private function assertOffline(Server $server): void
    {
        $details = \AegisOne\Facades\Daemon::server($server)->details();
        $state = (string) ($details['state'] ?? $details['data']['state'] ?? '');
        if (! in_array($state, ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Stop the server and confirm its offline state before changing Version Manager files.');
        }
    }

    /** @return list<string> */
    private function deleteServerFiles(Server $server, MinecraftTask $task): array
    {
        $files = ServerFiles::for($server);
        $quarantine = self::STAGING_ROOT.'/'.$task->uuid.'/wiped';
        $moved = [];
        try {
            $files->ensureDirectory($quarantine, $task->requestedBy);
            foreach ($files->list('/') as $index => $entry) {
                if (($entry['name'] ?? '') === 'minecraft-tools') {
                    continue;
                }
                $task->refresh();
                if ($task->status !== MinecraftTask::RUNNING) {
                    throw new InvalidArgumentException('The wipe was cancelled or stopped before all files were moved.');
                }
                $destination = $quarantine.'/'.$index.'-'.basename((string) $entry['path']);
                if ($files->exists($destination)) {
                    throw new InvalidArgumentException('A wipe quarantine destination already exists.');
                }
                // Record intent before the remote operation so a lost response
                // cannot make the rollback forget a completed move.
                $moved[] = ['from' => $entry['path'], 'to' => $destination];
                $files->rename($entry['path'], $destination, $task->requestedBy);
            }
            $task->refresh();
            if ($task->status !== MinecraftTask::RUNNING) {
                throw new InvalidArgumentException('The wipe was cancelled or stopped before quarantine cleanup.');
            }
        } catch (Throwable $exception) {
            $errors = [];
            foreach (array_reverse($moved) as $entry) {
                try {
                    if ($files->exists($entry['to']) && ! $files->exists($entry['from'])) {
                        $files->rename($entry['to'], $entry['from'], $task->requestedBy);
                    } elseif ($files->exists($entry['to']) && $files->exists($entry['from'])) {
                        $errors[] = $entry['to'];
                    }
                } catch (Throwable) {
                    $errors[] = $entry['to'];
                }
            }
            if ($errors !== []) {
                throw new \RuntimeException('The wipe failed and automatic rollback was incomplete. Inspect the retained safety backup and incoming directory.', 0, $exception);
            }
            throw $exception;
        }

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

    /** @param array<string, mixed> $payload */
    private function finalize(MinecraftTask $task, array $entry, array $payload): void
    {
        $server = $task->server;
        $files = ServerFiles::for($server);
        $staged = (string) $entry['path'];
        $fileName = (string) $entry['name'];
        $extension = mb_strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $installedJar = null;
        $journal = ['files' => [], 'variables' => [], 'image' => $server->image, 'image_touched' => false];

        try {
            if ($extension === 'jar') {
                $destination = ServerPath::join('/', $fileName);
                $this->replaceFile($task, $staged, $destination, $journal);
                $installedJar = $fileName;
            } elseif ($extension === 'zip') {
                $extracted = ServerPath::join((string) ($payload['stage_path'] ?? self::STAGING_ROOT.'/'.$task->uuid), 'extracted');
                $files->ensureDirectory($extracted, $task->requestedBy);
                $archiveBytes = $files->read($staged, 256 * 1024 * 1024);
                ArchiveSecurity::extract(
                    $archiveBytes,
                    $files,
                    $extracted,
                    $task->requestedBy,
                    true,
                    false,
                    ['allow_extension_target' => true],
                );
                $entries = $files->walk($extracted);
                $jar = $this->selectLoaderJar($entries, (string) ($payload['type'] ?? ''), $extracted);
                if ($jar === null) {
                    throw new InvalidArgumentException('This loader archive contains no runnable server JAR. Run the upstream Forge/NeoForge installer manually, then retry with the installed files.');
                }
                $this->moveExtractedContents($task, $extracted, $journal);
                $installedJar = $this->jarFilePath($this->relativeEntryPath((string) $jar['path'], $extracted));
            } else {
                throw new InvalidArgumentException('MCJars returned an unsupported archive type; expected JAR or ZIP.');
            }

            $this->updateConfiguration($task, $payload, $installedJar, $journal);
        } catch (Throwable $exception) {
            $rollbackErrors = $this->rollbackInstallation($task, $journal);
            if ($rollbackErrors !== []) {
                throw new \RuntimeException('The version installation failed and automatic rollback was incomplete. Inspect the retained safety backup and incoming directory before starting the server.', 0, $exception);
            }
            throw $exception;
        }

        $this->tasks->complete($task, [
            'type' => $payload['type'] ?? null,
            'version' => $payload['version'] ?? null,
            'minecraft_version' => $payload['minecraft_version'] ?? null,
            'jar' => $installedJar,
            'backup' => $payload['backup_path'] ?? null,
        ], 'Server files installed. Start the server only after reviewing the console configuration.');
    }

    /** @param list<array<string, mixed>> $entries */
    private function selectLoaderJar(array $entries, string $type, string $base): ?array
    {
        $candidates = array_values(array_filter($entries, function (array $entry) use ($type, $base): bool {
            if (! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)) {
                return false;
            }
            $relative = mb_strtolower(str_replace('\\', '/', $this->relativeEntryPath((string) ($entry['path'] ?? ''), $base)));
            $name = basename($relative);
            if (! str_ends_with($name, '.jar') || str_contains($name, 'installer')) {
                return false;
            }
            // Loader distributions commonly contain mods and libraries beside
            // the server JAR. Inspect the complete relative path, not just the
            // basename, so a nested mod cannot be selected as the server JAR.
            if (preg_match('#(^|/)(libraries|mods|plugins)(/|$)#i', $relative) === 1) {
                return false;
            }

            return $type === '' || str_contains($name, $type) || str_contains($name, 'server') || str_contains($name, 'universal');
        }));
        usort($candidates, function (array $a, array $b) use ($base): int {
            $score = function (array $entry) use ($base): int {
                $relative = mb_strtolower($this->relativeEntryPath((string) ($entry['path'] ?? ''), $base));

                return (str_contains($relative, 'server') ? 2 : 0)
                    + (str_contains($relative, 'universal') ? 1 : 0);
            };

            return $score($b) <=> $score($a);
        });

        return $candidates[0] ?? null;
    }

    private function relativeEntryPath(string $path, string $base): string
    {
        $base = rtrim($base, '/');
        if ($path !== '' && str_starts_with($path, $base.'/')) {
            return substr($path, strlen($base) + 1);
        }

        return basename($path);
    }

    private function jarFilePath(string $value): string
    {
        $value = trim($value);
        if ($value === '' || str_starts_with($value, '/') || str_contains($value, '\\') || str_contains($value, "\0")) {
            throw new InvalidArgumentException('The configured JAR path must be a safe server-relative path.');
        }
        $path = ServerPath::normalize($value);
        if ($path === '/') {
            throw new InvalidArgumentException('The configured JAR path is empty.');
        }

        return ltrim($path, '/');
    }

    private function replaceFile(MinecraftTask $task, string $from, string $to, array &$journal, bool $allowDirectory = false): void
    {
        $files = ServerFiles::for($task->server);
        $source = $files->find($from);
        if ($source === null || ($source['symlink'] ?? false)
            || (! ($source['file'] ?? false) && ! ($allowDirectory && ($source['directory'] ?? false)))) {
            throw new InvalidArgumentException('The staged version entry is missing, unsafe, or has an unexpected file type.');
        }
        $index = count($journal['files']);
        $journal['files'][] = [
            'source' => $from, 'destination' => $to, 'quarantine' => null,
            'had_original' => false, 'installed' => false,
        ];
        if ($files->exists($to)) {
            $destination = $files->find($to);
            if ($destination === null || ($destination['symlink'] ?? false)) {
                throw new InvalidArgumentException('The version destination is unsafe or disappeared during installation.');
            }
            $quarantine = ServerPath::join(
                ServerBackup::ROOT,
                'previous-'.$task->id.'-'.bin2hex(random_bytes(6)).'-'.substr(hash('sha256', $to), 0, 12),
            );
            $files->ensureDirectory(ServerBackup::ROOT, $task->requestedBy);
            // Record the intended quarantine before the remote call. If Wings
            // completes the rename but its response is lost, rollback can still
            // find and restore the original at this path.
            $journal['files'][$index]['had_original'] = true;
            $journal['files'][$index]['quarantine'] = $quarantine;
            $files->rename($to, $quarantine, $task->requestedBy);
        }
        // As above, an exception after a successful remote rename must not leave
        // the installed state unrecorded. Rollback checks both paths before
        // moving anything and refuses to overwrite a concurrent destination.
        $journal['files'][$index]['installed'] = true;
        $files->rename($from, $to, $task->requestedBy);
    }

    private function moveExtractedContents(MinecraftTask $task, string $source, array &$journal): void
    {
        $files = ServerFiles::for($task->server);
        $entries = $files->list($source);
        $destinations = [];
        foreach ($entries as $entry) {
            $name = (string) ($entry['name'] ?? '');
            if (($entry['symlink'] ?? false) || $name === 'minecraft-tools' || $name === '') {
                throw new InvalidArgumentException('The loader archive contains an unsafe link or reserved directory.');
            }
            $destination = ServerPath::join('/', $name);
            $key = mb_strtolower($destination);
            if (isset($destinations[$key])) {
                throw new InvalidArgumentException('The loader archive contains duplicate destination paths.');
            }
            $destinations[$key] = true;
        }
        foreach ($entries as $entry) {
            $this->replaceFile($task, $entry['path'], ServerPath::join('/', (string) $entry['name']), $journal, true);
        }
    }

    /** @return list<string> */
    private function rollbackInstallation(MinecraftTask $task, array $journal): array
    {
        $files = ServerFiles::for($task->server);
        $errors = [];
        foreach (array_reverse($journal['files']) as $entry) {
            $source = (string) $entry['source'];
            $destination = (string) $entry['destination'];
            try {
                $sourceExists = $files->exists($source);
                $destinationExists = $files->exists($destination);
                $installed = (bool) ($entry['installed'] ?? false);
                if ($installed && ! $sourceExists && ! $destinationExists) {
                    // Neither side of the attempted rename is present. Do not
                    // claim that rollback restored the incoming file.
                    $errors[] = $source;
                } elseif ($installed && $destinationExists) {
                    if ($sourceExists) {
                        $errors[] = $destination;
                    } else {
                        $files->rename($destination, $source, $task->requestedBy);
                    }
                }
                $quarantine = $entry['quarantine'];
                if (is_string($quarantine) && $quarantine !== '' && $files->exists($quarantine)) {
                    if ($files->exists($destination)) {
                        $errors[] = $destination;
                    } else {
                        $files->rename($quarantine, $destination, $task->requestedBy);
                    }
                }
            } catch (Throwable) {
                $errors[] = $destination;
            }
        }
        foreach (array_reverse($journal['variables']) as $variable) {
            try {
                if ($variable['existed']) {
                    $this->variables->update($task->server, (int) $variable['id'], (string) $variable['value']);
                } else {
                    ServerVariable::query()
                        ->where('server_id', $task->server->id)
                        ->where('variable_id', (int) $variable['id'])
                        ->delete();
                }
            } catch (Throwable) {
                $errors[] = 'variable:'.$variable['id'];
            }
        }
        if ($journal['image_touched']) {
            try {
                $this->dockerImages->update($task->server, (string) $journal['image']);
            } catch (Throwable) {
                $errors[] = 'docker-image';
            }
        }

        return array_values(array_unique($errors));
    }

    private function updateConfiguration(MinecraftTask $task, array $payload, string $jar, array &$journal): void
    {
        $server = $task->server;
        $server->loadMissing('egg.variables');
        $minecraft = (string) ($payload['minecraft_version'] ?? '');
        $type = (string) ($payload['type'] ?? '');
        $version = (string) ($payload['version'] ?? '');
        $values = [];
        if ($minecraft !== '') {
            $values['MC_VERSION'] = $minecraft;
            $values['MINECRAFT_VERSION'] = $minecraft;
        }
        $loaderVariables = [
            'forge' => 'FORGE_VERSION', 'neoforge' => 'NEOFORGE_VERSION',
            'paper' => 'PAPER_VERSION', 'purpur' => 'PAPER_VERSION',
            'fabric' => 'FABRIC_VERSION', 'quilt' => 'QUILT_VERSION',
            'spigot' => 'SPIGOT_VERSION', 'bukkit' => 'BUKKIT_VERSION',
            'vanilla' => 'VANILLA_VERSION', 'sponge' => 'SPONGE_VERSION',
            'bungeecord' => 'BUNGEE_VERSION', 'velocity' => 'VELOCITY_VERSION',
        ];
        if (isset($loaderVariables[$type])) {
            $values[$loaderVariables[$type]] = $version;
        }
        $updates = [];
        foreach ($server->egg?->variables ?? [] as $variable) {
            if (! $variable instanceof EggVariable) {
                continue;
            }
            $value = array_key_exists($variable->env_variable, $values) ? $values[$variable->env_variable] : null;
            if ((int) $variable->id === (int) ($payload['jar_variable_id'] ?? 0)) {
                $value = $jar;
            }
            if ($value !== null) {
                $updates[(int) $variable->id] = ['variable' => $variable, 'value' => (string) $value];
            }
        }
        foreach ($updates as $id => $update) {
            $original = ServerVariable::query()
                ->where('server_id', $server->id)
                ->where('variable_id', $id)
                ->first();
            $journal['variables'][$id] = [
                'id' => $id,
                'existed' => $original !== null,
                'value' => $original?->variable_value,
            ];
            $this->variables->update($server, $id, $update['value']);
        }
        $image = $payload['java_image'] ?? null;
        if (is_string($image) && $image !== '') {
            $journal['image_touched'] = true;
            $this->dockerImages->update($server, $image);
        }
    }

    private function jarVariable(Server $server): EggVariable
    {
        $server->loadMissing('egg.variables');
        $name = $this->setting('jar_variable', 'SERVER_JARFILE');
        $mapping = $this->eggMapping($server);
        $name = (string) ($mapping['jar_variable'] ?? $name);
        $variable = $server->egg?->variables->first(fn (EggVariable $variable): bool => $variable->env_variable === $name);
        if (! $variable instanceof EggVariable) {
            throw new InvalidArgumentException(sprintf('The configured JAR variable %s does not exist on this egg.', $name));
        }

        return $variable;
    }

    private function currentJarFile(Server $server, EggVariable $variable): string
    {
        $server->loadMissing(['egg.variables', 'serverVariables']);
        $resolved = $server->resolvedVariables()->first(fn (EggVariable $item): bool => $item->id === $variable->id);
        $value = (string) ($resolved?->server_value ?? $resolved?->default_value ?? $variable->default_value ?? 'server.jar');

        return $this->jarFilePath($value !== '' ? $value : 'server.jar');
    }

    /** @return list<array{label:string,image:string}> */
    private function javaCandidates(Server $server): array
    {
        $images = $server->egg?->docker_images ?? [];
        $result = [];
        foreach ($images as $label => $image) {
            if (is_string($image)) {
                $result[] = ['label' => is_string($label) ? $label : $image, 'image' => $image];
            }
        }

        return $result;
    }

    private function assertJavaImage(Server $server, ?string $image): ?string
    {
        if ($image === null || $image === '') {
            return null;
        }
        foreach ($this->javaCandidates($server) as $candidate) {
            if (hash_equals($candidate['image'], $image)) {
                return $image;
            }
        }
        throw new InvalidArgumentException('The selected Java image is not offered by this server egg.');
    }

    private function isDowngrade(?string $from, string $to): bool
    {
        if ($from === null || $from === '') {
            return false;
        }

        return version_compare($to, $from, '<');
    }

    private function assertAllowedType(string $type): string
    {
        $this->mcjars->assertType($type);
        if (! in_array($type, $this->allowedTypes(), true)) {
            throw new ProviderException('This server or proxy type is disabled by the Version Manager administrator.', 422);
        }

        return $type;
    }

    /** @return list<string> */
    private function allowedTypes(): array
    {
        $value = $this->setting('allowed_types', array_keys(McJarsClient::TYPES));
        $allowed = is_array($value) ? array_values(array_filter($value, 'is_string')) : array_keys(McJarsClient::TYPES);
        $allowed = array_values(array_intersect($allowed, array_keys(McJarsClient::TYPES)));

        return $allowed === [] ? array_keys(McJarsClient::TYPES) : $allowed;
    }

    /** @return list<string> */
    public function allowedHosts(): array
    {
        $value = $this->setting('download_hosts', self::DEFAULT_HOSTS);
        $hosts = is_array($value) ? array_values(array_filter($value, 'is_string')) : self::DEFAULT_HOSTS;

        return array_values(array_unique(array_map(fn (string $host): string => mb_strtolower(rtrim(trim($host), '.')), $hosts)));
    }

    private function hideExperimental(): bool
    {
        return (bool) $this->setting('hide_experimental', true);
    }

    private function assertBuildVisible(array $build, bool $includeSnapshots = false): void
    {
        if ($this->hideExperimental() && ($build['snapshot'] ?? false) && ! $includeSnapshots) {
            throw new ProviderException('Experimental versions are hidden by the administrator; explicitly enable snapshots to use this build.', 422);
        }
    }

    private function setting(string $key, mixed $default): mixed
    {
        return $this->extensions->settings('minecraft-tools')->get($key, $default);
    }

    /** @return array<string, mixed> */
    private function eggMapping(Server $server): array
    {
        $raw = $this->setting('egg_mapping', '{}');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            return [];
        }
        $key = (string) ($server->egg?->id ?? $server->egg?->name ?? '');
        $mapping = $decoded[$key] ?? $decoded[(string) ($server->egg?->name ?? '')] ?? [];

        return is_array($mapping) ? $mapping : [];
    }
}
