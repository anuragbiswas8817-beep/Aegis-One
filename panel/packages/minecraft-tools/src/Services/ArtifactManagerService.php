<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use InvalidArgumentException;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/** Server-local plugin/mod lifecycle operations; provider installs use the artifact queue. */
final class ArtifactManagerService implements TaskHandler
{
    private const string BACKUPS = '/minecraft-tools/backups';

    public function __construct(private readonly MinecraftTaskService $tasks) {}

    /** @return list<array<string,mixed>> */
    public function list(Server $server, string $kind): array
    {
        $directory = $this->directory($kind);
        $files = ServerFiles::for($server);
        if (! $files->exists($directory)) {
            return [];
        }
        $result = [];
        foreach ($files->list($directory) as $entry) {
            if (! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)) {
                continue;
            }
            $name = (string) $entry['name'];
            $disabled = str_ends_with($name, '.disabled');
            $base = $disabled ? mb_substr($name, 0, -9) : $name;
            if (! str_ends_with(mb_strtolower($base), '.jar')) {
                continue;
            }
            $result[] = [
                'name' => $name,
                'path' => $entry['path'],
                'size' => (int) ($entry['size'] ?? 0),
                'enabled' => ! $disabled,
                'kind' => $kind,
            ];
        }
        usort($result, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $result;
    }

    /** @return array<string,mixed> */
    public function start(Server $server, string $kind, array $input, ?User $actor = null): MinecraftTask
    {
        $this->directory($kind);
        $this->assertOffline($server);
        $action = (string) ($input['action'] ?? '');
        if (! in_array($action, ['enable', 'disable', 'delete'], true)) {
            throw new InvalidArgumentException('Unknown artifact action.');
        }
        $name = ServerPath::name((string) ($input['file'] ?? ''));
        $path = ServerPath::join($this->directory($kind), $name);
        $this->assertArtifactName($name);
        $files = ServerFiles::for($server);
        $artifact = $files->find($path);
        if ($artifact === null || ! ($artifact['file'] ?? false) || ($artifact['symlink'] ?? false)) {
            throw new InvalidArgumentException('The requested artifact is missing, not a regular file, or a symbolic link.');
        }
        $destination = $path;
        if ($action === 'disable') {
            if (str_ends_with($name, '.disabled')) {
                throw new InvalidArgumentException('This artifact is already disabled.');
            }
            $destination = $path.'.disabled';
        } elseif ($action === 'enable') {
            if (! str_ends_with($name, '.disabled')) {
                throw new InvalidArgumentException('This artifact is already enabled.');
            }
            $destination = mb_substr($path, 0, -9);
        }
        if ($action !== 'delete' && $files->exists($destination)) {
            throw new InvalidArgumentException('The destination artifact already exists; no files were overwritten.');
        }
        if ($action === 'delete') {
            $confirmation = (string) ($input['confirmation'] ?? '');
            if (! hash_equals('DELETE '.$name, $confirmation)) {
                throw new InvalidArgumentException('Type DELETE followed by the exact artifact name to confirm deletion.');
            }
        }
        $payload = [
            'kind' => $kind,
            'action' => $action,
            'file' => $name,
            'path' => $path,
            'destination' => $destination,
            'confirmation_verified' => $action === 'delete',
        ];

        return $this->tasks->start($server, 'artifact_manager', $payload, $actor, $action.':'.$kind.':'.hash('sha256', $payload['path'].$destination));
    }

    public function execute(MinecraftTask $task): void
    {
        if ($task->status !== MinecraftTask::RUNNING || ! $task->server instanceof Server) {
            return;
        }
        $server = $task->server;
        $payload = $task->payload ?? [];
        $kind = (string) ($payload['kind'] ?? '');
        $action = (string) ($payload['action'] ?? '');
        $this->directory($kind);
        if (! in_array($action, ['enable', 'disable', 'delete'], true)) {
            throw new InvalidArgumentException('The queued artifact action is invalid.');
        }
        $this->assertOffline($server);
        $path = ServerPath::assertAllowed($server, (string) ($payload['path'] ?? ''));
        $name = ServerPath::name((string) ($payload['file'] ?? ''));
        $this->assertArtifactName($name);
        $expected = ServerPath::join($this->directory($kind), $name);
        $files = ServerFiles::for($server);
        $artifact = $files->find($path);
        if ($path !== $expected || $artifact === null || ! ($artifact['file'] ?? false) || ($artifact['symlink'] ?? false)) {
            throw new InvalidArgumentException('The queued artifact is missing, unsafe, or no longer at the expected path.');
        }
        $expectedDestination = match ($action) {
            'disable' => $path.'.disabled',
            'enable' => mb_substr($path, 0, -9),
            'delete' => $path,
        };
        if (($action === 'disable' && str_ends_with($name, '.disabled'))
            || ($action === 'enable' && ! str_ends_with($name, '.disabled'))) {
            throw new InvalidArgumentException('The queued artifact is already in the requested state.');
        }
        if ($action === 'delete') {
            if (($payload['confirmation_verified'] ?? false) !== true) {
                throw new InvalidArgumentException('The queued deletion was not confirmed.');
            }
            $backup = $this->backupFile($task, $path);
            $files->delete($path, $task->requestedBy);
            $this->tasks->complete($task, ['path' => $path, 'backup' => $backup], 'Artifact moved to a rollback archive; use Recycle Bin for interactive recovery.');

            return;
        }
        $destination = ServerPath::assertAllowed($server, (string) ($payload['destination'] ?? ''));
        if ($destination !== $expectedDestination) {
            throw new InvalidArgumentException('The queued artifact destination does not match its action.');
        }
        if ($files->exists($destination)) {
            throw new InvalidArgumentException('The destination artifact already exists; no files were overwritten.');
        }
        $files->rename($path, $destination, $task->requestedBy);
        $this->tasks->complete($task, ['path' => $destination], $action === 'enable' ? 'Artifact enabled.' : 'Artifact disabled.');
    }

    public function reconcile(MinecraftTask $task): void
    {
        // Lifecycle tasks are short queue jobs and do not poll Wings downloads.
    }

    private function backupFile(MinecraftTask $task, string $path): string
    {
        $files = ServerFiles::for($task->server);
        $archive = $files->compress([$path], $task->requestedBy);
        $files->ensureDirectory(self::BACKUPS, $task->requestedBy);
        $name = 'artifact-'.$task->id.'-'.now()->format('Ymd-His').'.tar.gz';
        $destination = ServerPath::join(self::BACKUPS, $name);
        $files->rename('/'.ServerPath::name((string) ($archive['name'] ?? '')), $destination, $task->requestedBy);

        return $destination;
    }

    private function directory(string $kind): string
    {
        return match ($kind) {
            'plugins' => '/plugins',
            'mods' => '/mods',
            default => throw new InvalidArgumentException('Unknown artifact type.'),
        };
    }

    private function assertArtifactName(string $name): void
    {
        $base = str_ends_with($name, '.disabled') ? mb_substr($name, 0, -9) : $name;
        if (! str_ends_with(mb_strtolower($base), '.jar')) {
            throw new InvalidArgumentException('Only JAR artifacts can be managed here.');
        }
    }

    private function assertOffline(Server $server): void
    {
        $details = Daemon::server($server)->details();
        $state = (string) ($details['state'] ?? $details['data']['state'] ?? '');
        if (! in_array($state, ['offline', 'stopped'], true)) {
            throw new InvalidArgumentException('Stop the server and confirm its offline state before changing plugins or mods.');
        }
    }
}
