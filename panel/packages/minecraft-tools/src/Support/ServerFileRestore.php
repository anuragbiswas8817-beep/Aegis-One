<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use InvalidArgumentException;
use Throwable;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Services\ServerFiles;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/**
 * Extracts a Wings backup into an extension-owned staging directory and swaps
 * server entries only after the complete staged tree has passed inspection.
 *
 * The caller is responsible for creating a safety backup before invoking this
 * method. Cleanup after a successful swap is deliberately best-effort: the
 * safety archive remains available if a retained quarantine cannot be removed.
 */
final class ServerFileRestore
{
    /** @return array{restored:list<string>,retained:list<string>} */
    public static function restore(ServerFiles $files, string $archive, string $working, ?User $actor = null): array
    {
        $archive = ServerPath::assertAllowed($files->server(), $archive);
        $working = ServerPath::assertAllowed($files->server(), $working);
        if (! str_starts_with($working, '/minecraft-tools/incoming/')) {
            throw new InvalidArgumentException('Restore staging must be inside the extension incoming directory.');
        }
        $archiveEntry = $files->find($archive);
        if ($archiveEntry === null || ! ($archiveEntry['file'] ?? false) || ($archiveEntry['symlink'] ?? false)
            || (int) ($archiveEntry['size'] ?? 0) < 1) {
            throw new InvalidArgumentException('The rollback archive is missing, empty, or not a regular file.');
        }
        if ((int) ($archiveEntry['size'] ?? 0) > 256 * 1024 * 1024) {
            throw new InvalidArgumentException('The rollback archive exceeds the bounded 256 MB restore limit.');
        }
        // Inspect the complete TAR structure before asking Wings to write any
        // entries. In particular, links and reserved paths must be rejected
        // before extraction rather than discovered after a partial restore.
        ArchiveSecurity::inspectTar($files->read($archive, 256 * 1024 * 1024));
        if ($files->exists($working) && $files->list($working) !== []) {
            throw new InvalidArgumentException('The restore staging directory is not empty; choose a new task directory.');
        }
        $quarantine = $working.'-previous';
        if ($files->exists($quarantine)) {
            throw new InvalidArgumentException('The restore quarantine already exists; choose a new task directory.');
        }

        $files->ensureDirectory($working, $actor);
        $files->decompressInto($archive, $working, $actor);
        $staged = $files->list($working);
        if ($staged === []) {
            throw new InvalidArgumentException('The rollback archive did not contain any server files.');
        }

        // Wings performs the archive decompression. Inspect the resulting tree
        // before any live entry is moved, including links nested below folders.
        foreach ($files->walk($working, 20000, 32) as $entry) {
            $path = (string) ($entry['path'] ?? '');
            $relative = ltrim(substr($path, strlen($working)), '/');
            if (($entry['symlink'] ?? false) || $relative === 'minecraft-tools'
                || str_starts_with($relative, 'minecraft-tools/')) {
                throw new InvalidArgumentException('The rollback archive contains a symbolic link or reserved extension path.');
            }
        }
        foreach ($staged as $entry) {
            if (($entry['symlink'] ?? false) || (string) ($entry['name'] ?? '') === 'minecraft-tools') {
                throw new InvalidArgumentException('The rollback archive contains an unsafe top-level entry.');
            }
        }

        $current = array_values(array_filter(
            $files->list('/'),
            fn (array $entry): bool => (string) ($entry['name'] ?? '') !== 'minecraft-tools',
        ));
        $movedCurrent = [];
        $movedStaged = [];
        try {
            $files->ensureDirectory($quarantine, $actor);
            foreach ($current as $entry) {
                $from = (string) $entry['path'];
                $to = $quarantine.'/'.(string) $entry['name'];
                if ($files->exists($to)) {
                    throw new InvalidArgumentException('A restore quarantine destination already exists.');
                }
                $movedCurrent[] = ['from' => $from, 'to' => $to];
                $files->rename($from, $to, $actor);
            }
            foreach ($staged as $entry) {
                $from = (string) $entry['path'];
                $to = '/'.(string) $entry['name'];
                if ($files->exists($to)) {
                    throw new InvalidArgumentException('A restored server entry unexpectedly exists; no further entries were changed.');
                }
                $movedStaged[] = ['from' => $from, 'to' => $to];
                $files->rename($from, $to, $actor);
            }
        } catch (Throwable $exception) {
            $rollbackErrors = self::rollback($files, $movedStaged, $movedCurrent, $actor);
            if ($rollbackErrors !== []) {
                throw new InvalidArgumentException(
                    'The backup could not be restored and automatic rollback was incomplete. Inspect the retained safety backup and extension incoming directory before starting the server.',
                    0,
                    $exception,
                );
            }
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }
            throw new InvalidArgumentException('The backup could not be restored safely; the safety backup was retained.', 0, $exception);
        }

        $retained = [];
        // Once every staged entry is in place, cleanup cannot be allowed to
        // trigger the rollback path above. The separately created safety backup
        // is the recovery mechanism if any quarantine cleanup fails.
        foreach ($movedCurrent as $entry) {
            try {
                $files->delete($entry['to'], $actor);
            } catch (Throwable) {
                $retained[] = $entry['to'];
            }
        }
        try {
            if ($files->exists($working) && $files->list($working) === []) {
                $files->delete($working, $actor);
            }
        } catch (Throwable) {
            $retained[] = $working;
        }

        return [
            'restored' => array_map(fn (array $entry): string => $entry['to'], $movedStaged),
            'retained' => $retained,
        ];
    }

    /** @param list<array{from:string,to:string}> $movedStaged @param list<array{from:string,to:string}> $movedCurrent @return list<string> */
    private static function rollback(ServerFiles $files, array $movedStaged, array $movedCurrent, ?User $actor): array
    {
        $errors = [];
        $exists = fn (string $path): bool => $files->exists($path);
        $rename = function (string $from, string $to) use ($files, $actor): void {
            $files->rename($from, $to, $actor);
        };
        foreach (array_reverse($movedStaged) as $entry) {
            $error = MoveRollback::rollbackEntry($entry['from'], $entry['to'], $exists, $rename);
            if ($error !== null) {
                $errors[] = $error;
            }
        }
        foreach (array_reverse($movedCurrent) as $entry) {
            $error = MoveRollback::rollbackEntry($entry['from'], $entry['to'], $exists, $rename);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }
}
