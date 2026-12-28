<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use InvalidArgumentException;
use Throwable;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/** Reversible server-file deletion backed by Wings renames and a small JSON index. */
final class RecycleBinService
{
    private const string ROOT = '/minecraft-tools/recycle-bin';
    private const string ITEMS = '/minecraft-tools/recycle-bin/items';
    private const string INDEX = '/minecraft-tools/recycle-bin/index.json';

    /** @return list<array<string,mixed>> */
    public function list(Server $server): array
    {
        $result = [];
        foreach ($this->readIndex($server) as $entry) {
            $result[] = [
                'id' => $entry['id'],
                'name' => $entry['name'],
                'original_path' => $entry['original'],
                'size' => (int) ($entry['size'] ?? 0),
                'directory' => (bool) ($entry['directory'] ?? false),
                'deleted_at' => $entry['deleted_at'],
                'missing' => ! ServerFiles::for($server)->exists($entry['stored']),
            ];
        }
        usort($result, fn (array $a, array $b): int => strcmp((string) $b['deleted_at'], (string) $a['deleted_at']));

        return $result;
    }

    /** @return array<string,mixed> */
    public function trash(Server $server, string $path, ?User $actor = null): array
    {
        $path = $this->sourcePath($server, $path);
        $files = ServerFiles::for($server);
        $entry = $files->find($path);
        if ($entry === null || ($entry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The requested file or folder does not exist or is a symbolic link.');
        }
        // Read and validate the recovery index before moving the only copy of
        // the item. A malformed index must not strand an unindexed file.
        $index = $this->readIndex($server);
        $previousIndex = $index;
        $files->ensureDirectory(self::ITEMS, $actor);
        $id = bin2hex(random_bytes(16));
        $stored = self::ITEMS.'/'.$id;
        if ($files->exists($stored)) {
            throw new InvalidArgumentException('A recycle-bin destination collision occurred; try again.');
        }
        $newEntry = [
            'id' => $id,
            'name' => (string) $entry['name'],
            'original' => $path,
            'stored' => $stored,
            'size' => (int) ($entry['size'] ?? 0),
            'directory' => (bool) ($entry['directory'] ?? false),
            'deleted_at' => now()->toISOString(),
        ];
        $indexWithEntry = [...$index, $newEntry];

        // Journal the stored path before the move. If the process or response
        // is lost after Wings completes the rename, the only copy remains
        // recoverable through the index instead of becoming unindexed.
        try {
            $this->writeIndex($server, $indexWithEntry, $actor);
        } catch (Throwable $exception) {
            try {
                // No move was attempted by this method. If the source is still
                // present and no stored copy appeared, restore the old index.
                if ($files->exists($path) && ! $files->exists($stored)) {
                    $this->writeIndex($server, $previousIndex, $actor);
                }
            } catch (Throwable) {
                throw new \RuntimeException('The recycle-bin index update failed and the previous index could not be restored. Inspect the retained index files and source path.', 0, $exception);
            }
            throw $exception;
        }
        try {
            $files->rename($path, $stored, $actor);
        } catch (Throwable $exception) {
            $sourceAfter = null;
            $storedAfter = null;
            $inspectionFailed = false;
            try {
                $sourceAfter = $files->find($path);
                $storedAfter = $files->find($stored);
            } catch (Throwable) {
                $inspectionFailed = true;
            }

            if ($exception instanceof InvalidArgumentException && !$inspectionFailed && $sourceAfter !== null && $storedAfter === null) {
                // A preflight rejection proves that no move was attempted.
                // Restore the old index; if that fails, the retained pending
                // entry still records both paths and the source remains available.
                try {
                    $this->writeIndex($server, $previousIndex, $actor);
                } catch (Throwable) {
                    throw new \RuntimeException('The recycle-bin move failed and the previous index could not be restored. Inspect the retained index files and source path.', 0, $exception);
                }
            }

            // Any unconfirmed transport failure keeps the new index entry,
            // including a source-only state that may have a concurrent writer.
            // If both paths are absent, the entry makes the loss visible instead
            // of silently dropping the only recovery record.
            throw new \RuntimeException('The recycle-bin move was not confirmed; inspect the retained index and both paths before retrying.', 0, $exception);
        }

        return $this->publicEntry($newEntry);
    }

    /** @return array<string,mixed> */
    public function restore(Server $server, string $id, ?User $actor = null): array
    {
        $index = $this->readIndex($server);
        $position = $this->position($index, $id);
        $entry = $index[$position];
        $files = ServerFiles::for($server);
        $original = $this->sourcePath($server, $entry['original']);
        $storedEntry = $files->find($entry['stored']);
        if ($storedEntry === null || ($storedEntry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The recycled item is missing or is a symbolic link; it cannot be restored safely.');
        }
        if ($files->exists($original)) {
            throw new InvalidArgumentException('The original destination already exists; move it aside before restoring.');
        }
        $files->ensureDirectory(dirname($original), $actor);
        try {
            $files->rename($entry['stored'], $original, $actor);
        } catch (Throwable $exception) {
            // A lost response does not prove which path contains the recycled
            // item. Keep the old index entry and both paths for manual recovery
            // rather than deleting the only record or overwriting a replacement.
            throw new \RuntimeException('The recycle-bin restore was not confirmed; the index entry and both paths were retained for recovery.', 0, $exception);
        }
        $remaining = array_values(array_filter($index, fn (array $item): bool => $item['id'] !== $id));
        try {
            $this->writeIndex($server, $remaining, $actor);
        } catch (Throwable $exception) {
            $rollbackError = null;
            try {
                if ($files->exists($original) && ! $files->exists($entry['stored'])) {
                    $files->rename($original, $entry['stored'], $actor);
                }
            } catch (Throwable $renameException) {
                $rollbackError = $renameException;
            }
            try {
                // Retaining the old entry is safe in every endpoint state: it
                // preserves the stored path even when the restore did not finish.
                $this->writeIndex($server, array_values($index), $actor);
            } catch (Throwable $indexException) {
                $rollbackError = $indexException;
            }
            if ($rollbackError !== null) {
                throw new \RuntimeException('The recycle-bin restore failed and its previous index could not be verified. Inspect the retained index files and both paths.', 0, $exception);
            }
            throw $exception;
        }

        return ['id' => $id, 'restored_path' => $original];
    }

    public function delete(Server $server, string $id, string $confirmation, ?User $actor = null): void
    {
        if (! hash_equals('DELETE '.$id, $confirmation)) {
            throw new InvalidArgumentException('Type DELETE followed by the exact recycle-bin ID to permanently delete it.');
        }
        $index = $this->readIndex($server);
        $position = $this->position($index, $id);
        $entry = $index[$position];
        $stored = ServerPath::normalize($entry['stored']);
        if (! str_starts_with($stored, self::ITEMS.'/')) {
            throw new InvalidArgumentException('The recycle-bin entry has an unsafe storage path.');
        }
        $files = ServerFiles::for($server);
        $storedEntry = $files->find($stored);
        if ($storedEntry === null || ($storedEntry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The recycled item is missing or is a symbolic link.');
        }
        $remaining = array_values(array_filter($index, fn (array $item): bool => $item['id'] !== $id));
        $deleteAttempted = false;
        try {
            // Remove the index entry first so a failed permanent delete can be
            // rolled back without losing the only record of the stored path.
            $this->writeIndex($server, $remaining, $actor);
            $deleteAttempted = true;
            $files->delete($stored, $actor);
        } catch (Throwable $exception) {
            if ($deleteAttempted) {
                try {
                    // Wings may have completed the delete before a lost response.
                    // In that case the remaining index is the correct state;
                    // restoring the old entry would create a missing-item record.
                    if (! $files->exists($stored)) {
                        return;
                    }
                } catch (Throwable) {
                    // If existence cannot be verified, retain the old index and
                    // surface the original failure for manual reconciliation.
                }
            }
            try {
                $this->writeIndex($server, array_values($index), $actor);
            } catch (Throwable $indexException) {
                throw new \RuntimeException('The permanent delete failed and the previous recycle-bin index could not be restored. Inspect the retained index files and stored path.', 0, $exception);
            }
            throw $exception;
        }
    }

    /** @return array{url:string,name:string} */
    public function download(Server $server, string $id, ?User $actor = null): array
    {
        $index = $this->readIndex($server);
        $entry = $index[$this->position($index, $id)];
        $stored = ServerFiles::for($server)->find($entry['stored']);
        if (($entry['directory'] ?? false) || $stored === null || ($stored['symlink'] ?? false) || ! ($stored['file'] ?? false)) {
            throw new InvalidArgumentException('Only existing recycled files can be downloaded; restore folders instead.');
        }

        return [
            'name' => $entry['name'],
            'url' => ServerFiles::for($server)->downloadUrl($entry['stored'], $actor),
        ];
    }

    /** @return list<array<string,mixed>> */
    private function readIndex(Server $server): array
    {
        $files = ServerFiles::for($server);
        if (! $files->exists(self::INDEX)) {
            return [];
        }
        $data = json_decode($files->read(self::INDEX, 16 * 1024 * 1024), true);
        if (! is_array($data) || ! array_is_list($data)) {
            throw new InvalidArgumentException('The recycle-bin index is invalid; inspect it before changing items.');
        }
        $result = [];
        foreach ($data as $entry) {
            if (! is_array($entry) || ! is_string($entry['id'] ?? null) || ! preg_match('/^[a-f0-9]{32}$/D', $entry['id'])
                || ! is_string($entry['original'] ?? null) || ! is_string($entry['stored'] ?? null)
                || ! is_string($entry['name'] ?? null) || $entry['name'] === ''
                || ! is_string($entry['deleted_at'] ?? null)
                || $entry['stored'] !== self::ITEMS.'/'.$entry['id']) {
                throw new InvalidArgumentException('The recycle-bin index contains an invalid entry.');
            }
            $original = ServerPath::assertAllowed($server, $entry['original']);
            if ($original === '/' || $original === '/minecraft-tools' || str_starts_with($original, '/minecraft-tools/')) {
                throw new InvalidArgumentException('The recycle-bin index contains an unsafe original path.');
            }
            $entry['original'] = $original;
            $result[] = $entry;
        }

        return $result;
    }

    /** @param list<array<string,mixed>> $index */
    private function writeIndex(Server $server, array $index, ?User $actor): void
    {
        $files = ServerFiles::for($server);
        $files->ensureDirectory(self::ROOT, $actor);
        $encoded = json_encode(array_values($index), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        $suffix = bin2hex(random_bytes(12));
        $temporary = self::ROOT.'/index-'.$suffix.'.tmp';
        $previous = self::ROOT.'/index-'.$suffix.'.previous';
        if ($files->exists($temporary) || $files->exists($previous)) {
            throw new InvalidArgumentException('A recycle-bin index temporary path already exists.');
        }

        $hadPrevious = $files->exists(self::INDEX);
        $failure = null;
        try {
            $files->write($temporary, $encoded, $actor);
            if ($hadPrevious) {
                $files->rename(self::INDEX, $previous, $actor);
            }
            $files->rename($temporary, self::INDEX, $actor);
        } catch (Throwable $exception) {
            $failure = $exception;
        }

        if ($failure === null) {
            $this->cleanupIndexFile($files, $previous, $actor);
            $this->cleanupIndexFile($files, $temporary, $actor);

            return;
        }

        // A remote rename can succeed while its HTTP response is lost. Read the
        // destination before deciding whether to restore the old index.
        $reconcileError = null;
        try {
            $current = $files->exists(self::INDEX) ? $files->read(self::INDEX, 16 * 1024 * 1024) : null;
            if (is_string($current) && hash_equals($encoded, $current)) {
                $this->cleanupIndexFile($files, $previous, $actor);
                $this->cleanupIndexFile($files, $temporary, $actor);

                return;
            }
            if ($current === null && $files->exists($previous)) {
                $files->rename($previous, self::INDEX, $actor);
            }
        } catch (Throwable $exception) {
            $reconcileError = $exception;
        }
        $this->cleanupIndexFile($files, $temporary, $actor);
        if ($reconcileError !== null) {
            throw new \RuntimeException('The recycle-bin index update failed and its previous state could not be verified. Inspect the retained index files.', 0, $failure);
        }

        // Keep the old index when the new one was not installed. If the old
        // index was moved aside, the rename above restored it before this point.
        if ($hadPrevious && ! $files->exists(self::INDEX) && $files->exists($previous)) {
            throw new \RuntimeException('The recycle-bin index update failed and the previous index remains retained at '.$previous, 0, $failure);
        }
        throw $failure;
    }

    private function cleanupIndexFile(ServerFiles $files, string $path, ?User $actor): void
    {
        try {
            if ($files->exists($path)) {
                $files->delete($path, $actor);
            }
        } catch (Throwable) {
            // The valid index is already in place; a retained temporary file is
            // safer than turning a successful update into a rollback.
        }
    }

    /** @param list<array<string,mixed>> $index */
    private function position(array $index, string $id): int
    {
        if (! preg_match('/^[a-f0-9]{32}$/D', $id)) {
            throw new InvalidArgumentException('Invalid recycle-bin ID.');
        }
        foreach ($index as $position => $entry) {
            if (hash_equals($entry['id'], $id)) {
                return $position;
            }
        }
        throw new InvalidArgumentException('The recycle-bin item was not found.');
    }

    private function sourcePath(Server $server, string $path): string
    {
        $path = ServerPath::assertAllowed($server, $path);
        if ($path === '/' || $path === '/minecraft-tools' || str_starts_with($path, '/minecraft-tools/')) {
            throw new InvalidArgumentException('The server root and extension-owned directories cannot be recycled.');
        }

        return $path;
    }

    /** @return array<string,mixed> */
    private function publicEntry(array $entry): array
    {
        return [
            'id' => $entry['id'], 'name' => $entry['name'], 'original_path' => $entry['original'],
            'size' => (int) ($entry['size'] ?? 0), 'directory' => (bool) ($entry['directory'] ?? false),
            'deleted_at' => $entry['deleted_at'], 'missing' => false,
        ];
    }
}
