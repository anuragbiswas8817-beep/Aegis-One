<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use AegisOne\Enum\JwtScope;
use AegisOne\Facades\Activity;
use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Exceptions\Http\Server\FileSizeTooLargeException;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Services\Daemon\DaemonConnection;
use AegisOne\Services\Nodes\NodeJwt;
use AegisOneExtensions\MinecraftTools\Support\ServerPath;

/**
 * Small extension-owned wrapper around Wings files. All paths cross this boundary
 * as absolute server-relative paths and are converted to Wings root-relative form.
 */
final class ServerFiles
{
    public function __construct(private readonly Server $server) {}

    public static function for(Server $server): self
    {
        return new self($server);
    }

    public function server(): Server
    {
        return $this->server;
    }

    /** @return list<array<string, mixed>> */
    public function list(string $directory = '/'): array
    {
        $directory = ServerPath::assertAllowed($this->server, $directory);
        $rows = Daemon::server($this->server)->files()->getDirectory($this->wingsDirectory($directory));

        return array_values(array_map(fn (array $row): array => $this->normalizeEntry($row, $directory), $rows));
    }

    /** @return array<string, mixed>|null */
    public function find(string $path): ?array
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        $parent = dirname($path);
        $name = basename($path);
        try {
            $entries = $this->list($parent === '.' ? '/' : $parent);
        } catch (DaemonConnectionException $exception) {
            if ($exception->getStatusCode() === 404) {
                return null;
            }
            throw $exception;
        }
        foreach ($entries as $entry) {
            if (($entry['name'] ?? null) === $name) {
                return $entry;
            }
        }

        return null;
    }

    public function exists(string $path): bool
    {
        return $this->find($path) !== null;
    }

    public function read(string $path, int $maxBytes = 16 * 1024 * 1024): string
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        if ($maxBytes < 1 || $maxBytes > 256 * 1024 * 1024) {
            throw new InvalidArgumentException('The requested read size is outside the supported range.');
        }

        // Check Wings' metadata before asking the daemon to buffer the response.
        // The post-read check is still required because a running server can grow
        // a file between the directory listing and the contents request.
        $entry = $this->find($path);
        if ($entry === null || ! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The requested server file is missing, not regular, or a symbolic link.');
        }
        if ((int) ($entry['size'] ?? 0) > $maxBytes) {
            throw new FileSizeTooLargeException();
        }
        // FilesClient::getContent() only checks Content-Length and then buffers
        // the body. Use the same daemon transport with streaming enabled so a
        // missing or incorrect header cannot bypass this package's bound.
        $response = DaemonConnection::forNode($this->server->node)->request('GET', "/api/servers/{$this->server->uuid}/files/contents", [
            'query' => ['file' => ServerPath::relative($path)],
            'stream' => true,
        ]);
        $body = $response->toPsrResponse()->getBody();
        $contents = '';
        $size = 0;
        $declaredSize = null;
        try {
            $length = trim($response->header('Content-Length'));
            if ($length !== '') {
                if (! ctype_digit($length)) {
                    throw new \InvalidArgumentException('Wings returned an invalid Content-Length for the requested file.');
                }
                $declaredSize = (int) $length;
                if ($declaredSize > $maxBytes) {
                    throw new FileSizeTooLargeException();
                }
            }

            while (! $body->eof()) {
                $chunk = $body->read(min(8192, $maxBytes + 1 - $size));
                if ($chunk === '') {
                    if ($body->eof()) {
                        break;
                    }
                    throw new \RuntimeException('Wings returned an incomplete file response.');
                }
                $size += strlen($chunk);
                if ($size > $maxBytes) {
                    throw new FileSizeTooLargeException();
                }
                if ($declaredSize !== null && $size > $declaredSize) {
                    throw new \RuntimeException('Wings returned more file data than its Content-Length declared.');
                }
                $contents .= $chunk;
            }
            if ($declaredSize !== null && $size !== $declaredSize) {
                throw new \RuntimeException('Wings returned fewer file bytes than its Content-Length declared.');
            }
        } finally {
            $body->close();
        }
        if ($size !== (int) ($entry['size'] ?? 0)) {
            throw new \RuntimeException('The server file changed size while it was being read; retry the read.');
        }

        return $contents;
    }

    public function write(string $path, string $contents, ?User $actor = null): void
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        Daemon::server($this->server)->files()->putContent(ServerPath::relative($path), $contents);
        $this->log('file.write', ['path' => $path, 'bytes' => strlen($contents)], $actor);
    }

    public function mkdir(string $path, ?User $actor = null): void
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        $parent = dirname($path);
        Daemon::server($this->server)->files()->createDirectory(
            basename($path),
            $this->wingsDirectory($parent === '.' ? '/' : $parent),
        );
        $this->log('file.mkdir', ['path' => $path], $actor);
    }

    public function ensureDirectory(string $path, ?User $actor = null): void
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        if ($path === '/') {
            return;
        }
        $existing = $this->find($path);
        if ($existing !== null) {
            if (($existing['symlink'] ?? false) || ! ($existing['directory'] ?? false)) {
                throw new InvalidArgumentException('A required parent path is not a real directory.');
            }

            return;
        }
        $parent = dirname($path);
        $this->ensureDirectory($parent === '.' ? '/' : $parent, $actor);
        $this->mkdir($path, $actor);
    }

    public function rename(string $from, string $to, ?User $actor = null): void
    {
        $from = ServerPath::assertAllowed($this->server, $from);
        $to = ServerPath::assertAllowed($this->server, $to);
        if ($from === $to) {
            throw new InvalidArgumentException('The source and destination are the same.');
        }
        $sourceEntry = $from === '/' ? null : $this->find($from);
        if ($from === '/' || $sourceEntry === null) {
            throw new InvalidArgumentException('The rename source does not exist or is the server root.');
        }
        if ($this->exists($to)) {
            throw new InvalidArgumentException('The destination already exists; no files were overwritten.');
        }
        try {
            Daemon::server($this->server)->files()->renameFiles('/', [[
                'from' => ServerPath::relative($from),
                'to' => ServerPath::relative($to),
            ]]);
        } catch (\Throwable $exception) {
            // Wings does not return an operation id. A source-absent/destination-
            // present check cannot distinguish a completed rename from a
            // concurrent replacement with identical metadata, so never turn a
            // lost response into a successful move. Callers can recover from
            // the two retained paths without overwriting either one.
            throw new \RuntimeException('Wings did not confirm the rename; inspect both paths before retrying.', 0, $exception);
        }
        $sourceAfter = $this->find($from);
        $destinationAfter = $this->find($to);
        if ($sourceAfter !== null || $destinationAfter === null
            || ! $this->sameEntry($sourceEntry, $destinationAfter)) {
            throw new \RuntimeException('Wings did not confirm the rename; inspect both paths before retrying.');
        }
        $this->log('file.rename', ['from' => $from, 'to' => $to], $actor);
    }

    public function copy(string $path, ?User $actor = null): string
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        $before = $this->list(dirname($path) === '.' ? '/' : dirname($path));
        Daemon::server($this->server)->files()->copyFile(ServerPath::relative($path));
        $after = $this->list(dirname($path) === '.' ? '/' : dirname($path));
        $oldNames = array_column($before, 'name');
        $created = array_values(array_filter($after, fn (array $entry): bool => ! in_array($entry['name'], $oldNames, true)));
        if (count($created) !== 1) {
            throw new \RuntimeException('Wings did not return a single copied path; inspect the directory before retrying.');
        }
        $destination = ServerPath::join(dirname($path) === '.' ? '/' : dirname($path), $created[0]['name']);
        $this->log('file.copy', ['from' => $path, 'to' => $destination], $actor);

        return $destination;
    }

    public function delete(string $path, ?User $actor = null): void
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        if ($path === '/') {
            throw new InvalidArgumentException('Deleting the server root is refused.');
        }
        $existedBefore = $this->find($path) !== null;
        try {
            Daemon::server($this->server)->files()->deleteFiles('/', [ServerPath::relative($path)]);
        } catch (\Throwable $exception) {
            try {
                // A lost response is safe to reconcile only if this request
                // started with an existing path and absence is now confirmed.
                // If it was already absent, a failed request must remain an error.
                if ($existedBefore && $this->find($path) === null) {
                    $this->log('file.delete', ['path' => $path], $actor);

                    return;
                }
            } catch (\Throwable) {
                // Preserve the original failure when reconciliation is unknown.
            }
            throw $exception;
        }
        if ($this->find($path) !== null) {
            throw new \RuntimeException('Wings did not confirm the deletion; the path still exists.');
        }
        $this->log('file.delete', ['path' => $path], $actor);
    }

    /** @return array<string, mixed> */
    public function compress(array $paths, ?User $actor = null): array
    {
        $paths = array_values(array_map(fn (string $path): string => ServerPath::assertAllowed($this->server, $path), $paths));
        if ($paths === []) {
            throw new InvalidArgumentException('At least one path is required for an archive.');
        }
        $archive = Daemon::server($this->server)->files()->compressFiles('/', array_map(ServerPath::relative(...), $paths));
        $this->log('file.compress', ['paths' => $paths, 'archive' => $archive['name'] ?? null], $actor);

        return $archive;
    }

    public function decompress(string $archive, ?User $actor = null): void
    {
        throw new InvalidArgumentException('Direct server-root decompression is refused; extract into an extension staging directory instead.');
    }

    public function decompressInto(string $archive, string $directory, ?User $actor = null): void
    {
        $archive = ServerPath::assertAllowed($this->server, $archive);
        $directory = ServerPath::assertAllowed($this->server, $directory);
        if ($directory === '/') {
            throw new InvalidArgumentException('Archive extraction into the server root is refused; use a staging directory.');
        }
        if ($archive === $directory || str_starts_with($archive, $directory.'/')) {
            throw new InvalidArgumentException('The archive must be outside the extraction staging directory.');
        }
        $entry = $this->find($archive);
        if ($entry === null || ! ($entry['file'] ?? false) || ($entry['symlink'] ?? false)) {
            throw new InvalidArgumentException('The archive is missing, not regular, or a symbolic link.');
        }
        $this->ensureDirectory($directory, $actor);
        $temporary = ServerPath::join($directory, 'decompress-'.bin2hex(random_bytes(12)).'.tmp');
        if ($this->exists($temporary)) {
            throw new InvalidArgumentException('A temporary extraction archive already exists.');
        }

        $moveAttempted = false;
        $failure = null;
        try {
            // Wings resolves both the input archive and output directory from
            // one root. Move the input into that root, then restore it after
            // extraction; never pass a server-relative path as the basename.
            $moveAttempted = true;
            $this->rename($archive, $temporary, $actor);
            Daemon::server($this->server)->files()->decompressFile(
                $this->wingsDirectory($directory),
                basename($temporary),
            );
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        if ($moveAttempted) {
            try {
                $temporaryEntry = $this->find($temporary);
                $archiveEntry = $this->find($archive);
                if ($temporaryEntry === null) {
                    // A failed rename may have happened before Wings changed
                    // anything. The original is sufficient in that case; a
                    // missing temporary file after a successful move is not.
                    $originalIntact = $archiveEntry !== null && ($archiveEntry['file'] ?? false)
                        && ! ($archiveEntry['symlink'] ?? false)
                        && (int) ($archiveEntry['size'] ?? 0) === (int) ($entry['size'] ?? 0);
                    if ($failure === null || ! $originalIntact) {
                        throw new \RuntimeException('The original archive could not be located after extraction.');
                    }
                } else {
                    if (! ($temporaryEntry['file'] ?? false) || ($temporaryEntry['symlink'] ?? false)
                        || (int) ($temporaryEntry['size'] ?? 0) !== (int) ($entry['size'] ?? 0)) {
                        throw new \RuntimeException('The temporary archive changed during extraction.');
                    }
                    if ($archiveEntry !== null) {
                        // Never overwrite a concurrently recreated original or
                        // a pre-existing collision at the random temporary path.
                        throw new \RuntimeException('Both the original and temporary archives exist; automatic restoration was refused.');
                    }
                    $this->rename($temporary, $archive, $actor);
                }
            } catch (\Throwable $restoreException) {
                if ($failure instanceof \Throwable) {
                    throw new \RuntimeException('Archive extraction failed and the original archive could not be restored from staging. Inspect the extension incoming directory before retrying.', 0, $failure);
                }
                throw $restoreException;
            }
        }
        if ($failure instanceof \Throwable) {
            throw $failure;
        }
        $this->log('file.decompress', ['archive' => $archive, 'directory' => $directory], $actor);
    }

    /** @return list<array<string, mixed>> */
    public function walk(string $directory, int $maxEntries = 5000, int $maxDepth = 12): array
    {
        $directory = ServerPath::assertAllowed($this->server, $directory);
        $result = [];
        $visit = function (string $path, int $depth) use (&$visit, &$result, $maxEntries, $maxDepth): void {
            if ($depth > $maxDepth || count($result) >= $maxEntries) {
                throw new \RuntimeException('The extracted archive exceeds the safe inspection limit.');
            }
            foreach ($this->list($path) as $entry) {
                $result[] = $entry;
                if (($entry['directory'] ?? false) && ! ($entry['symlink'] ?? false)) {
                    $visit($entry['path'], $depth + 1);
                }
                if (count($result) > $maxEntries) {
                    throw new \RuntimeException('The extracted archive contains too many entries.');
                }
            }
        };
        $visit($directory, 0);

        return $result;
    }

    /** Return a short-lived Wings URL; never persist or expose the JWT. */
    public function downloadUrl(string $path, ?User $actor = null): string
    {
        $path = ServerPath::assertAllowed($this->server, $path);
        $token = app(NodeJwt::class)->issue(
            $this->server->node,
            JwtScope::FileDownload,
            identifiedBy: ($actor?->id ?? 'system').$this->server->uuid,
            expiresAt: CarbonImmutable::now()->addMinutes(10),
            user: $actor,
            claims: ['file_path' => $path, 'server_uuid' => $this->server->uuid],
        );

        return sprintf('%s/download/file?token=%s', $this->server->node->getConnectionAddress(), $token->toString());
    }

    /** @param array<string, mixed> $expected @param array<string, mixed> $actual */
    private function sameEntry(array $expected, array $actual): bool
    {
        foreach (['file', 'directory', 'symlink'] as $key) {
            if (($expected[$key] ?? null) !== ($actual[$key] ?? null)) {
                return false;
            }
        }
        if (! ($expected['directory'] ?? false) && (int) ($expected['size'] ?? 0) !== (int) ($actual['size'] ?? 0)) {
            return false;
        }

        return true;
    }

    private function wingsDirectory(string $directory): string
    {
        $relative = ServerPath::relative($directory);

        return $relative === '' ? '/' : $relative;
    }

    private function normalizeEntry(array $row, string $directory): array
    {
        $name = (string) ($row['name'] ?? '');
        if ($name === '' || $name === '.' || $name === '..' || str_contains($name, '/') || str_contains($name, '\\')) {
            throw new \UnexpectedValueException('Wings returned an unsafe file name.');
        }
        $directory = ServerPath::normalize($directory);

        return [
            'name' => $name,
            'path' => ServerPath::join($directory, $name),
            'size' => (int) ($row['size'] ?? 0),
            'file' => (bool) ($row['file'] ?? false),
            'directory' => (bool) ($row['directory'] ?? (! ($row['file'] ?? false))),
            'symlink' => (bool) ($row['symlink'] ?? false),
            'mime' => $row['mime'] ?? null,
            'modified' => $row['modified'] ?? null,
        ];
    }

    private function log(string $event, array $properties, ?User $actor): void
    {
        $entry = Activity::event('server:minecraft-tools.'.$event)
            ->subject($this->server)
            ->property($properties);
        if ($actor instanceof User) {
            $entry->actor($actor);
        } else {
            $entry->anonymous();
        }
        $entry->log();
    }
}
