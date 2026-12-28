<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use InvalidArgumentException;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/** Wings-side rollback archives; panel disk is never used as a staging area. */
final class ServerBackup
{
    public const string ROOT = '/minecraft-tools/backups';

    public function __construct(private readonly ServerFiles $files) {}

    public static function for(Server $server): self
    {
        return new self(ServerFiles::for($server));
    }

    /** @return array{path:string,name:string,size:int} */
    public function create(string $label, ?User $actor = null): array
    {
        $entries = $this->files->list('/');
        $paths = [];
        foreach ($entries as $entry) {
            $name = (string) ($entry['name'] ?? '');
            // Keep the extension's own rollback directory out of the archive;
            // including it would recursively grow each backup.
            if ($name === 'minecraft-tools' || $name === '') {
                continue;
            }
            $paths[] = ServerPath::join('/', $name);
        }
        if ($paths === []) {
            throw new InvalidArgumentException('There are no server files to back up.');
        }

        $archive = $this->files->compress($paths, $actor);
        $name = ServerPath::name((string) ($archive['name'] ?? ''));
        $this->files->ensureDirectory(self::ROOT, $actor);
        $destination = ServerPath::join(self::ROOT, $label.'.tar.gz');
        if ($this->files->exists($destination)) {
            throw new InvalidArgumentException('A rollback archive with that name already exists.');
        }
        $this->files->rename('/'.$name, $destination, $actor);

        return [
            'path' => $destination,
            'name' => $label.'.tar.gz',
            'size' => (int) ($archive['size'] ?? 0),
        ];
    }

    /** @return list<array{path:string,name:string,size:int}> */
    public function list(): array
    {
        if (! $this->files->exists(self::ROOT)) {
            return [];
        }
        $result = [];
        foreach ($this->files->list(self::ROOT) as $entry) {
            if (! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)) {
                continue;
            }
            $name = (string) $entry['name'];
            if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,240}\.tar\.gz$/D', $name)) {
                continue;
            }
            $result[] = ['path' => $entry['path'], 'name' => $name, 'size' => (int) $entry['size']];
        }
        usort($result, fn (array $a, array $b): int => strcmp($b['name'], $a['name']));

        return $result;
    }

    /** @return array{path:string,name:string,size:int} */
    public function find(string $path): array
    {
        $path = ServerPath::assertAllowed($this->files->server(), $path);
        if (dirname($path) !== self::ROOT || ! str_ends_with($path, '.tar.gz')) {
            throw new InvalidArgumentException('Rollback archives must be inside the extension backup directory.');
        }
        foreach ($this->list() as $backup) {
            if ($backup['path'] === $path) {
                return $backup;
            }
        }
        throw new InvalidArgumentException('The requested rollback archive does not exist.');
    }
}
