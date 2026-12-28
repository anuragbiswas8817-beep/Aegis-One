<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Models\Server;
use AegisOne\Services\Daemon\DaemonConnection;
use AegisOne\Services\Daemon\FilesClient;

/** Extension-owned transport where Wings returns identifiers that core FilesClient discards. */
class WingsDownloadClient
{
    public function __construct(
        private readonly Server $server,
        private readonly DaemonConnection $connection,
        private readonly FilesClient $files,
    ) {}

    public static function forServer(Server $server): self
    {
        $connection = DaemonConnection::forNode($server->node);

        return new self($server, $connection, FilesClient::forServer($server->uuid, $connection));
    }

    public function ensureDirectory(string $directory): void
    {
        try {
            $this->files->getDirectory($directory);

            return;
        } catch (DaemonConnectionException $exception) {
            if ($exception->getStatusCode() !== 404) {
                throw $exception;
            }
        }

        $parent = dirname($directory);
        if ($parent !== '/' && $parent !== $directory) {
            $this->ensureDirectory($parent);
        }
        $this->files->createDirectory(basename($directory), $parent === '.' ? '/' : $parent);
    }

    /** @return list<array<string, mixed>> */
    public function directory(string $directory): array
    {
        return $this->files->getDirectory($directory);
    }

    public function pull(string $url, string $directory, string $fileName): string
    {
        $response = $this->connection->request('POST', "/api/servers/{$this->server->uuid}/files/pull", [
            'json' => [
                'url' => $url,
                'root' => $directory,
                'file_name' => $fileName,
                'use_header' => false,
                'foreground' => false,
            ],
        ]);
        $data = $this->connection->decode($response, [
            'identifier' => ['required', 'string', 'uuid'],
        ]);

        return $data['identifier'];
    }

    /** @return array<string, array{identifier: string, progress: float}> */
    public function activeDownloads(): array
    {
        $response = $this->connection->request('GET', "/api/servers/{$this->server->uuid}/files/pull");
        $data = $this->connection->decode($response, [
            'downloads' => ['present', 'nullable', 'array', 'list'],
        ]);
        return $this->normalizeActiveDownloads($data['downloads'] ?? []);
    }

    /** @return array<string, array{identifier: string, progress: float}> */
    private function normalizeActiveDownloads(array $rows): array
    {
        $downloads = [];
        foreach ($rows as $download) {
            if (! is_array($download)) {
                continue;
            }
            // Download.MarshalJSON in Wings uses the exported Go field names.
            // Accept lower-case keys as well for compatibility with tagged payloads.
            $identifier = $download['Identifier'] ?? $download['identifier'] ?? null;
            $progress = $download['Progress'] ?? $download['progress'] ?? null;
            if (! is_string($identifier) || ! is_numeric($progress)) {
                continue;
            }
            $downloads[$identifier] = [
                'identifier' => $identifier,
                'progress' => max(0.0, min(1.0, (float) $progress)),
            ];
        }

        return $downloads;
    }

    public function cancel(string $identifier): void
    {
        $this->connection->request('DELETE', "/api/servers/{$this->server->uuid}/files/pull/".rawurlencode($identifier));
    }

    public function moveIntoDestination(string $stagingPath, string $directory, string $fileName): void
    {
        $from = ltrim($stagingPath, '/');
        $to = ltrim($directory, '/').'/'.$fileName;
        $this->connection->request('PUT', "/api/servers/{$this->server->uuid}/files/rename", [
            'json' => [
                'root' => '/',
                'files' => [['from' => $from, 'to' => $to]],
            ],
        ]);
    }
}
