<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;

final class CurseForgeClient extends HttpProviderClient
{
    private const string BASE = 'https://api.curseforge.com';
    private const int MINECRAFT_GAME_ID = 432;
    private const int PAGE_SIZE = 50;
    private const array LOADER_TYPES = [
        'any' => 0,
        'forge' => 1,
        'cauldron' => 2,
        'liteloader' => 3,
        'fabric' => 4,
        'quilt' => 5,
        'neoforge' => 6,
    ];
    private const array TYPE_LOADERS = [
        0 => 'any', 1 => 'forge', 2 => 'cauldron', 3 => 'liteloader',
        4 => 'fabric', 5 => 'quilt', 6 => 'neoforge',
    ];

    private DownloadUrlResolver $resolver;
    /** @var array<string, array<mixed>> */
    private array $projectDetails = [];

    public function __construct(private readonly string $apiKey, int $timeout = 15, ?DownloadUrlResolver $resolver = null)
    {
        parent::__construct($timeout);
        $this->resolver = $resolver ?? new DownloadUrlResolver(timeout: $timeout);
    }

    public function id(): string { return 'curseforge'; }
    public function name(): string { return 'CurseForge'; }
    public function description(): string { return 'Minecraft mods and files from CurseForge.'; }
    public function isConfigured(): bool { return $this->apiKey !== ''; }

    public function search(string $query, ?string $gameVersion, ?string $loader, int $page): array
    {
        $this->assertConfigured();
        $warning = null;
        $params = [
            'gameId' => $this->minecraftGameId(),
            'searchFilter' => $query,
            'pageSize' => self::PAGE_SIZE,
            'index' => ($page - 1) * self::PAGE_SIZE,
            'sortField' => 2,
            'sortOrder' => 'desc',
        ];
        $hasGameVersion = $gameVersion !== null && $gameVersion !== '';
        if ($hasGameVersion) {
            $params['gameVersion'] = $gameVersion;
        }
        $loaderType = $this->loaderType($loader);
        if ($loaderType !== null && $hasGameVersion) {
            $params['modLoaderType'] = $loaderType;
        } elseif ($loader !== null && $loader !== '') {
            $warning = 'CurseForge loader filters require a Minecraft game version and a supported mod loader; results are unfiltered by loader.';
        }
        $data = $this->request('GET', self::BASE.'/v1/mods/search', $params, $this->headers());
        $items = [];
        foreach ($this->items($data['data'] ?? []) as $project) {
            if (is_array($project)) {
                $items[] = $this->projectFromResponse($project);
            }
        }

        return [
            'items' => $items,
            'pagination' => $this->pagination($data['pagination'] ?? null, $page),
            ...($warning !== null ? ['warning' => $warning] : []),
        ];
    }

    public function versions(string $project, ?string $gameVersion, ?string $loader, ?string $platform, int $page): array
    {
        $this->assertConfigured();
        $projectModel = $this->project($project);
        $warning = null;
        $params = [
            'pageSize' => self::PAGE_SIZE,
            'index' => ($page - 1) * self::PAGE_SIZE,
        ];
        $hasGameVersion = $gameVersion !== null && $gameVersion !== '';
        if ($hasGameVersion) {
            $params['gameVersion'] = $gameVersion;
        }
        $requestedLoader = $loader ?? $this->loaderForPlatform($platform);
        $loaderType = $this->loaderType($requestedLoader);
        if ($loaderType !== null) {
            $params['modLoaderType'] = $loaderType;
        } elseif (($requestedLoader !== null && $requestedLoader !== '') || $platform !== null) {
            $warning = 'CurseForge cannot filter this platform or loader; results are unfiltered by loader.';
        }
        $data = $this->request('GET', self::BASE.'/v1/mods/'.rawurlencode($projectModel->id).'/files', $params, $this->headers());
        $items = [];
        foreach ($this->items($data['data'] ?? []) as $file) {
            if (is_array($file)) {
                $items[] = $this->versionFromFile($projectModel, $file);
            }
        }

        return [
            'project' => $projectModel,
            'items' => $items,
            'pagination' => $this->pagination($data['pagination'] ?? null, $page),
            ...($warning !== null ? ['warning' => $warning] : []),
        ];
    }

    public function project(string $project): ProviderProject
    {
        $this->assertConfigured();
        $requested = trim($project);
        if ($requested === '') {
            throw new ProviderException('A CurseForge project ID or slug is required.', 422);
        }
        if (ctype_digit($requested)) {
            return $this->projectById($requested);
        }

        // CurseForge's mod detail and file routes use the numeric mod ID. Resolve
        // a slug through search first instead of sending it to those routes.
        $data = $this->request('GET', self::BASE.'/v1/mods/search', [
            'gameId' => $this->minecraftGameId(),
            'searchFilter' => $requested,
            'pageSize' => self::PAGE_SIZE,
            'index' => 0,
        ], $this->headers());
        foreach ($this->items($data['data'] ?? []) as $candidate) {
            if (! is_array($candidate)) {
                continue;
            }
            $id = $this->text($candidate['id'] ?? null, 255);
            $slug = $this->text($candidate['slug'] ?? null, 255);
            if ($id === '' || (mb_strtolower($slug) !== mb_strtolower($requested) && $id !== $requested)) {
                continue;
            }

            return $this->projectById($id);
        }

        throw new ProviderException('The CurseForge project was not found.', 404);
    }

    private function projectById(string $id): ProviderProject
    {
        $data = $this->request('GET', self::BASE.'/v1/mods/'.rawurlencode($id), [], $this->headers());
        if (! isset($data['data']) || ! is_array($data['data'])) {
            throw new ProviderException('CurseForge returned an invalid project.', 502);
        }
        $details = $data['data'];
        $this->projectDetails[$id] = $details;
        $this->projectDetails[(string) ($details['id'] ?? $id)] = $details;
        $slug = $this->text($details['slug'] ?? null, 255);
        if ($slug !== '') {
            $this->projectDetails[$slug] = $details;
        }

        return $this->projectFromResponse($details);
    }

    public function version(string $project, string $version, ?string $platform = null): ProviderVersion
    {
        $projectModel = $this->project($project);
        $data = $this->request('GET', self::BASE.'/v1/mods/'.rawurlencode($projectModel->id).'/files/'.rawurlencode($version), [], $this->headers());
        if (! isset($data['data']) || ! is_array($data['data'])
            || (string) ($data['data']['modId'] ?? '') !== $projectModel->id) {
            throw new ProviderException('The file does not belong to the requested project.', 404);
        }
        $model = $this->versionFromFile($projectModel, $data['data']);
        $platformLoader = $this->loaderForPlatform($platform);
        if ($platformLoader !== null && isset(self::LOADER_TYPES[$platformLoader])
            && $model->loaders !== [] && ! in_array($platformLoader, $model->loaders, true)) {
            throw new ProviderException('This file does not support the requested platform.', 422);
        }

        return $model;
    }

    public function download(string $project, string $version, ?string $file = null, ?string $platform = null): DownloadPlan
    {
        $model = $this->version($project, $version, $platform);
        $selected = $model->selectFile($file);
        $details = $this->projectDetails[$project]
            ?? $this->projectDetails[$model->project->id]
            ?? $this->projectDetails[$model->project->slug]
            ?? $this->request('GET', self::BASE.'/v1/mods/'.rawurlencode($model->project->id), [], $this->headers())['data']
            ?? [];
        if (! is_array($details)) {
            $details = [];
        }
        if (($details['allowModDistribution'] ?? true) === false) {
            throw new ProviderException('This CurseForge project does not permit redistribution.', 422);
        }
        if (($selected->size ?? 0) < 1) {
            throw new ProviderException('CurseForge did not provide a verifiable file size.', 422);
        }
        $response = $this->request(
            'GET',
            self::BASE.'/v1/mods/'.rawurlencode($model->project->id).'/files/'.rawurlencode($selected->id).'/download-url',
            [],
            $this->headers(),
        );
        $responseData = $response['data'] ?? null;
        $url = is_string($responseData)
            ? $responseData
            : (is_array($responseData) ? ($responseData['url'] ?? null) : null);
        if (! is_string($url) || $url === '') {
            throw new ProviderException('CurseForge did not provide a download URL.', 422);
        }
        $resolved = $this->resolver->resolve(
            $url,
            ['mediafilez.forgecdn.net', 'edge.forgecdn.net', 'media.forgecdn.net', 'api.curseforge.com'],
            $selected->size,
            $selected->name,
            probe: true,
        );
        $resolvedFile = new ProviderFile(
            id: $selected->id,
            name: $resolved->fileName ?? $selected->name,
            size: $resolved->size ?? $selected->size,
            hashes: $selected->hashes,
            primary: $selected->primary,
            platform: $selected->platform,
            downloadUrl: $resolved->url,
        );

        return new DownloadPlan($model, $resolvedFile, $resolved->url);
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new ProviderException('CurseForge is not configured. An administrator must add its API key.', 422);
        }
    }

    /** @return array{x-api-key: string} */
    private function headers(): array
    {
        return ['x-api-key' => $this->apiKey];
    }

    private function minecraftGameId(): int
    {
        // CurseForge's stable Minecraft game identifier; avoiding a games-list
        // lookup also prevents a renamed game from changing provider routes.
        return self::MINECRAFT_GAME_ID;
    }

    private function loaderType(?string $loader): ?int
    {
        if ($loader === null || $loader === '') {
            return null;
        }

        return self::LOADER_TYPES[mb_strtolower($loader)] ?? null;
    }

    private function loaderForPlatform(?string $platform): ?string
    {
        return match ($platform) {
            'paper' => 'paper',
            'velocity' => 'velocity',
            'waterfall' => 'bungee',
            default => null,
        };
    }

    private function loaderFromGameVersion(string $value): ?string
    {
        $normalized = mb_strtolower(str_replace([' ', '-'], '', $value));

        return match ($normalized) {
            'any' => 'any',
            'forge' => 'forge',
            'cauldron' => 'cauldron',
            'liteloader' => 'liteloader',
            'fabric' => 'fabric',
            'quilt' => 'quilt',
            'neoforge' => 'neoforge',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function pagination(mixed $pagination, int $page): array
    {
        return [
            'page' => $page,
            'per_page' => self::PAGE_SIZE,
            'count' => is_array($pagination) ? (int) ($pagination['resultCount'] ?? 0) : 0,
            'total' => is_array($pagination) && is_numeric($pagination['totalCount'] ?? null) ? (int) $pagination['totalCount'] : null,
            'has_more' => is_array($pagination) && (int) ($pagination['index'] ?? 0) + (int) ($pagination['pageSize'] ?? self::PAGE_SIZE) < (int) ($pagination['totalCount'] ?? 0),
        ];
    }

    private function projectFromResponse(array $data): ProviderProject
    {
        $slug = $this->text($data['slug'] ?? null, 255);
        $indexes = $data['latestFilesIndexes'] ?? [];
        $loaders = [];
        $gameVersions = [];
        if (is_array($indexes)) {
            foreach ($indexes as $index) {
                if (! is_array($index)) {
                    continue;
                }
                $loader = self::TYPE_LOADERS[(int) ($index['modLoader'] ?? 0)] ?? null;
                if ($loader !== null && $loader !== 'any') {
                    $loaders[] = $loader;
                }
                if (is_string($index['gameVersion'] ?? null)) {
                    $gameVersions[] = $index['gameVersion'];
                }
            }
        }

        return new ProviderProject(
            id: $this->text($data['id'] ?? null, 255),
            slug: $slug,
            name: $this->text($data['name'] ?? $slug, 255),
            summary: $this->text($data['summary'] ?? null),
            url: 'https://www.curseforge.com/minecraft/mc-mods/'.rawurlencode($slug),
            loaders: array_values(array_unique($loaders)),
            gameVersions: array_values(array_unique($gameVersions)),
        );
    }

    private function versionFromFile(ProviderProject $project, array $file): ProviderVersion
    {
        $fileId = $this->text($file['id'] ?? null, 255);
        $loaders = [];
        $details = $this->projectDetails[$project->id] ?? $this->projectDetails[$project->slug] ?? [];
        foreach ($this->items($details['latestFilesIndexes'] ?? []) as $index) {
            if (is_array($index) && (string) ($index['fileId'] ?? '') === $fileId) {
                $loader = self::TYPE_LOADERS[(int) ($index['modLoader'] ?? 0)] ?? null;
                if ($loader !== null && $loader !== 'any') {
                    $loaders[] = $loader;
                }
            }
        }
        $hashes = [];
        $fileHashes = is_array($file['hashes'] ?? null) ? $file['hashes'] : [];
        foreach ($fileHashes as $hash) {
            if (! is_array($hash)) {
                continue;
            }
            $algorithm = [1 => 'sha1', 2 => 'md5'][(int) ($hash['algo'] ?? 0)] ?? null;
            if ($algorithm !== null && is_string($hash['value'] ?? null) && $hash['value'] !== '') {
                $hashes[] = ['algorithm' => $algorithm, 'value' => $hash['value']];
            }
        }
        $size = (int) ($file['fileLength'] ?? 0);
        if ($size < 1) {
            $size = (int) ($file['fileSizeOnDisk'] ?? 0);
        }
        $name = $this->text($file['fileName'] ?? $file['displayName'] ?? null, 255);
        $gameVersions = $this->strings($file['gameVersions'] ?? []);
        foreach ($gameVersions as $key => $gameVersion) {
            $loader = $this->loaderFromGameVersion($gameVersion);
            if ($loader !== null) {
                if ($loader !== 'any') {
                    $loaders[] = $loader;
                }
                unset($gameVersions[$key]);
            }
        }

        return new ProviderVersion(
            project: $project,
            id: $fileId,
            name: $this->text($file['displayName'] ?? $name, 255),
            channel: $this->channel($file['releaseType'] ?? null),
            publishedAt: is_string($file['fileDate'] ?? null) ? $file['fileDate'] : null,
            gameVersions: array_values($gameVersions),
            loaders: array_values(array_unique($loaders)),
            files: [new ProviderFile(
                id: $fileId,
                name: $name,
                size: $size > 0 ? $size : null,
                hashes: $hashes,
                primary: true,
                downloadUrl: is_string($file['downloadUrl'] ?? null) ? $file['downloadUrl'] : null,
            )],
        );
    }
}
