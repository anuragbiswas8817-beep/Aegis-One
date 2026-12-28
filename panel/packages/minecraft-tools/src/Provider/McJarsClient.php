<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use Illuminate\Support\Facades\Http;
use Throwable;
use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;
use AegisOneExtensions\MinecraftTools\Support\ResolvedDownload;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

/**
 * MCJars' documented agent catalog. Markdown is used for deterministic reads;
 * the public Streamable HTTP MCP discovery remains available at /mcp.
 */
final class McJarsClient
{
    public const string BASE = 'https://mcjars.com';
    public const array TYPES = [
        'vanilla' => 'Vanilla', 'bedrock' => 'Bedrock', 'paper' => 'Paper',
        'forge' => 'Forge', 'fabric' => 'Fabric', 'neoforge' => 'NeoForge',
        'quilt' => 'Quilt', 'bungeecord' => 'BungeeCord', 'spigot' => 'Spigot',
        'bukkit' => 'Bukkit', 'velocity' => 'Velocity', 'purpur' => 'Purpur',
        'sponge' => 'Sponge',
    ];

    public function __construct(private readonly int $timeout = 20, private readonly ?DownloadUrlResolver $resolver = null) {}

    /** @return array<string, string> */
    public function types(): array
    {
        return self::TYPES;
    }

    public function assertType(string $type): string
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new ProviderException('MCJars does not advertise this server or proxy type.', 422);
        }

        return $type;
    }

    /**
     * @return list<array{version:string,minecraft_version:string,channel:string,platform:string,date:?string,url:string,name:string,snapshot:bool}>
     */
    public function versions(string $type, ?string $minecraftVersion = null, string $channel = 'stable'): array
    {
        $this->assertType($type);
        if (! in_array($channel, ['stable', 'snapshot', 'all'], true)) {
            throw new ProviderException('Choose stable, snapshot, or all channels.', 422);
        }
        $markdown = $this->markdown($type, true);
        $rows = $this->parseRows($markdown);
        $rows = array_values(array_filter($rows, function (array $row) use ($minecraftVersion, $channel): bool {
            if ($channel !== 'all' && $row['channel'] !== $channel) {
                return false;
            }
            if ($minecraftVersion !== null && $minecraftVersion !== '' && $row['minecraft_version'] !== $minecraftVersion) {
                return false;
            }

            return true;
        }));

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function find(string $type, string $version, ?string $minecraftVersion = null, string $channel = 'all'): ?array
    {
        foreach ($this->versions($type, $minecraftVersion, $channel) as $row) {
            if ($row['version'] === $version) {
                return $row;
            }
        }

        return null;
    }

    /** Resolve redirects manually and require a final Content-Length. */
    public function resolveDownload(string $type, string $version, array $allowedHosts, ?string $minecraftVersion = null): array
    {
        $row = $this->find($this->assertType($type), $version, $minecraftVersion);
        if ($row === null) {
            throw new ProviderException('The selected MCJars build is no longer available.', 404);
        }
        $resolver = $this->resolver ?? new DownloadUrlResolver(timeout: $this->timeout);
        $resolved = $resolver->resolve(
            $row['url'],
            $allowedHosts,
            fileName: $row['name'],
            probe: true,
            allowExternalSource: false,
        );
        if ($resolved->size === null || $resolved->size < 1) {
            throw new ProviderException('MCJars did not provide a verifiable download size.', 422);
        }

        return [
            'build' => $row,
            'url' => $resolved->url,
            'size' => $resolved->size,
            'file_name' => $resolved->fileName ?? $row['name'],
        ];
    }

    public function markdown(string $type, bool $full = false): string
    {
        $this->assertType($type);
        $url = self::BASE.'/'.rawurlencode($type).'.md'.($full ? '?full=1' : '');
        try {
            $response = Http::withHeaders(['Accept' => 'text/markdown', 'User-Agent' => 'Aegis-One-MinecraftTools/0.1'])
                ->timeout($this->timeout)
                ->connectTimeout(min(5, $this->timeout))
                ->get($url);
            if (! $response->successful()) {
                throw new ProviderException('MCJars could not provide the requested catalog.', 502);
            }
            $body = $response->body();
            if (strlen($body) > 4 * 1024 * 1024) {
                throw new ProviderException('The MCJars catalog is too large to read safely.', 502);
            }

            return $body;
        } catch (ProviderException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new ProviderException('MCJars could not be reached; try again later.', 502);
        }
    }

    /** @return list<array{version:string,minecraft_version:string,channel:string,platform:string,date:?string,url:string,name:string,snapshot:bool}> */
    public function parseRows(string $markdown): array
    {
        $rows = [];
        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (! str_starts_with($line, '- ') || substr_count($line, '|') < 5) {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $parts[0] = preg_replace('/^-\s+/', '', $parts[0]) ?? $parts[0];
            if (count($parts) < 6 || ! str_starts_with($parts[1], 'Minecraft ')) {
                continue;
            }
            $url = $parts[5];
            if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            try {
                UrlPolicy::assertHttps($url);
            } catch (ProviderException) {
                continue;
            }
            $version = $parts[0];
            $minecraft = mb_substr($parts[1], mb_strlen('Minecraft '));
            $channel = mb_strtolower($parts[2]);
            if (! in_array($channel, ['stable', 'snapshot'], true) || $version === '' || $minecraft === '') {
                continue;
            }
            $path = parse_url($url, PHP_URL_PATH);
            $name = is_string($path) ? rawurldecode(basename($path)) : '';
            if ($name === '' || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,254}$/D', $name)) {
                continue;
            }
            $rows[] = [
                'version' => $version,
                'minecraft_version' => $minecraft,
                'channel' => $channel,
                'platform' => $parts[3],
                'date' => $parts[4] === 'Unknown date' ? null : $parts[4],
                'url' => $url,
                'name' => $name,
                'snapshot' => $channel === 'snapshot',
            ];
        }

        return $rows;
    }
}
