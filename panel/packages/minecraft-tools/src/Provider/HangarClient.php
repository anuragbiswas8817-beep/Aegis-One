<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;

final class HangarClient extends HttpProviderClient
{
    private const string BASE = 'https://hangar.papermc.io/api/v1';
    private const int PAGE_SIZE = 25;
    private const array PLATFORMS = ['PAPER', 'WATERFALL', 'VELOCITY'];
    private const array MINECRAFT_PLATFORMS = ['paper', 'waterfall'];

    private DownloadUrlResolver $resolver;

    public function __construct(int $timeout = 15, ?DownloadUrlResolver $resolver = null)
    {
        parent::__construct($timeout);
        $this->resolver = $resolver ?? new DownloadUrlResolver(timeout: $timeout);
    }

    public function id(): string { return 'hangar'; }
    public function name(): string { return 'Hangar'; }
    public function description(): string { return 'Paper, Waterfall, and Velocity plugins from Hangar.'; }

    public function search(string $query, ?string $gameVersion, ?string $loader, int $page): array
    {
        $data = $this->request('GET', self::BASE.'/projects', [
            'query' => $query,
            'limit' => self::PAGE_SIZE,
            'offset' => ($page - 1) * self::PAGE_SIZE,
        ]);
        $rows = $this->items($data['result'] ?? []);
        $items = [];
        foreach ($rows as $project) {
            if (! is_array($project)) {
                continue;
            }
            $model = $this->projectFromResponse($project);
            if ($this->matchesProject($model, $gameVersion, $loader)) {
                $items[] = $model;
            }
        }
        $pagination = is_array($data['pagination'] ?? null) ? $data['pagination'] : [];
        $offset = (int) ($pagination['offset'] ?? ($page - 1) * self::PAGE_SIZE);
        $total = is_numeric($pagination['count'] ?? null) ? (int) $pagination['count'] : null;
        $hasMore = $total !== null ? $offset + count($rows) < $total : count($rows) === self::PAGE_SIZE;

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'total' => $total,
                'has_more' => $hasMore,
            ],
            ...($gameVersion !== null || $loader !== null ? ['warning' => 'Hangar filters are applied to the returned page; compatibility metadata may be incomplete.'] : []),
        ];
    }

    public function versions(string $project, ?string $gameVersion, ?string $loader, ?string $platform, int $page): array
    {
        $projectModel = $this->project($project);
        $platform = $this->normalizePlatform($platform);
        $loader = $this->normalizeLoader($loader);
        $projectIdentifier = $projectModel->slug !== '' ? $projectModel->slug : $projectModel->id;
        $params = [
            'limit' => self::PAGE_SIZE,
            'offset' => ($page - 1) * self::PAGE_SIZE,
        ];
        $requestedPlatform = $platform ?? $this->platformForLoader($loader);
        $apiPlatform = $this->apiPlatform($requestedPlatform);
        if ($apiPlatform !== null) {
            $params['platform'] = $apiPlatform;
        }
        $data = $this->request('GET', self::BASE.'/projects/'.rawurlencode($projectIdentifier).'/versions', $params);
        $rows = $this->items($data['result'] ?? []);
        $items = [];
        foreach ($rows as $version) {
            if (! is_array($version)) {
                continue;
            }
            $model = $this->versionFromResponse($projectModel, $version, $requestedPlatform);
            if ($this->matchesVersion($model, $gameVersion, $loader, $requestedPlatform)) {
                $items[] = $model;
            }
        }
        $pagination = is_array($data['pagination'] ?? null) ? $data['pagination'] : [];
        $offset = (int) ($pagination['offset'] ?? ($page - 1) * self::PAGE_SIZE);
        $total = is_numeric($pagination['count'] ?? null) ? (int) $pagination['count'] : null;
        $hasMore = $total !== null ? $offset + count($rows) < $total : count($rows) === self::PAGE_SIZE;

        return [
            'project' => $projectModel,
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'total' => $total,
                'has_more' => $hasMore,
            ],
        ];
    }

    public function project(string $project): ProviderProject
    {
        $data = $this->request('GET', self::BASE.'/projects/'.rawurlencode($project));
        if (isset($data['result']) && is_array($data['result'])) {
            $data = $data['result'];
        }
        if (! is_array($data)) {
            throw new ProviderException('Hangar returned an invalid project.', 502);
        }

        return $this->projectFromResponse($data);
    }

    public function version(string $project, string $version, ?string $platform = null): ProviderVersion
    {
        $projectModel = $this->project($project);
        $platform = $this->normalizePlatform($platform);
        $data = $this->request('GET', self::BASE.'/versions/'.rawurlencode($version));
        if (isset($data['result']) && is_array($data['result'])) {
            $data = $data['result'];
        }
        if (! is_array($data) || (string) ($data['projectId'] ?? '') !== $projectModel->id) {
            throw new ProviderException('The version does not belong to the requested project.', 404);
        }
        $model = $this->versionFromResponse($projectModel, $data, $platform);
        $platforms = array_map(fn (ProviderFile $file): ?string => $file->platform, $model->files);
        if ($platform !== null && ($model->files === [] || ! in_array($platform, $platforms, true))) {
            throw new ProviderException('This version does not have a download for the requested platform.', 422);
        }

        return $model;
    }

    public function download(string $project, string $version, ?string $file = null, ?string $platform = null): DownloadPlan
    {
        $platform = $this->normalizePlatform($platform);
        $model = $this->version($project, $version, $platform);
        $platform ??= $model->platform;
        if ($platform === null) {
            $platforms = array_values(array_unique(array_filter(array_map(fn (ProviderFile $item): ?string => $item->platform, $model->files))));
            if (count($platforms) === 1) {
                $platform = $platforms[0];
            } else {
                throw new ProviderException('Choose a Hangar platform (paper, waterfall, or velocity) before downloading.', 422);
            }
        }
        $selected = $model->selectFile($file, mb_strtolower($platform));
        if ($selected->downloadUrl === null || ($selected->size ?? 0) < 1) {
            throw new ProviderException('Hangar does not provide a hosted file with a verifiable size for this platform.', 422);
        }
        $resolved = $this->resolver->resolve(
            $selected->downloadUrl,
            ['hangarcdn.papermc.io', 'hangar.papermc.io'],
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

    private function projectFromResponse(array $data): ProviderProject
    {
        $namespace = is_array($data['namespace'] ?? null) ? $data['namespace'] : [];
        $slug = $this->text($namespace['slug'] ?? $data['slug'] ?? $data['name'] ?? null, 255);
        $owner = $this->text($namespace['owner'] ?? $data['owner'] ?? 'projects', 255);
        $supported = is_array($data['supportedPlatforms'] ?? null) ? $data['supportedPlatforms'] : [];
        $loaders = [];
        $gameVersions = [];
        foreach ($supported as $platform => $versions) {
            $normalizedPlatform = mb_strtolower((string) $platform);
            $loaders[] = $normalizedPlatform;
            if (! in_array($normalizedPlatform, self::MINECRAFT_PLATFORMS, true)) {
                continue;
            }
            foreach ($this->strings($versions) as $version) {
                $gameVersions[] = $version;
            }
        }

        return new ProviderProject(
            id: $this->text($data['id'] ?? null, 255),
            slug: $slug,
            name: $this->text($data['name'] ?? $slug, 255),
            summary: $this->text($data['description'] ?? null),
            url: 'https://hangar.papermc.io/'.rawurlencode($owner).'/'.rawurlencode($slug),
            loaders: array_values(array_unique($loaders)),
            gameVersions: array_values(array_unique($gameVersions)),
        );
    }

    private function versionFromResponse(ProviderProject $project, array $data, ?string $platform = null): ProviderVersion
    {
        $platform = $this->normalizePlatform($platform);
        $id = $this->text($data['id'] ?? null, 255);
        $downloads = is_array($data['downloads'] ?? null) ? $data['downloads'] : [];
        $files = [];
        $loaders = [];
        $gameVersions = [];
        foreach ($downloads as $apiPlatform => $download) {
            $normalizedPlatform = mb_strtolower((string) $apiPlatform);
            $loaders[] = $normalizedPlatform;
            if (in_array($normalizedPlatform, self::MINECRAFT_PLATFORMS, true)) {
                foreach ($this->dependenciesForPlatform($data, $normalizedPlatform) as $gameVersion) {
                    $gameVersions[] = $gameVersion;
                }
            }
            if (! is_array($download)) {
                continue;
            }
            $info = is_array($download['fileInfo'] ?? null) ? $download['fileInfo'] : [];
            $name = $this->text($info['name'] ?? null, 255);
            $size = isset($info['sizeBytes']) && is_numeric($info['sizeBytes']) ? (int) $info['sizeBytes'] : null;
            $hashes = [];
            if (is_string($info['sha256Hash'] ?? null) && $info['sha256Hash'] !== '') {
                $hashes[] = ['algorithm' => 'sha256', 'value' => $info['sha256Hash']];
            }
            $files[] = new ProviderFile(
                id: $id.':'.$normalizedPlatform.':'.$name,
                name: $name,
                size: $size !== null && $size > 0 ? $size : null,
                hashes: $hashes,
                primary: true,
                platform: $normalizedPlatform,
                downloadUrl: is_string($download['downloadUrl'] ?? null) ? $download['downloadUrl'] : null,
            );
        }
        if ($platform !== null) {
            $files = array_values(array_filter($files, fn (ProviderFile $file): bool => $file->platform === $platform));
            $loaders = $files === [] ? [] : [$platform];
            $gameVersions = in_array($platform, self::MINECRAFT_PLATFORMS, true)
                ? $this->dependenciesForPlatform($data, $platform)
                : [];
        }
        $channel = is_array($data['channel'] ?? null) ? $this->text($data['channel']['name'] ?? 'unknown', 64) : 'unknown';

        return new ProviderVersion(
            project: $project,
            id: $id,
            name: $this->text($data['name'] ?? $id, 255),
            channel: mb_strtolower($channel),
            publishedAt: is_string($data['createdAt'] ?? null) ? $data['createdAt'] : null,
            gameVersions: array_values(array_unique($gameVersions)),
            loaders: array_values(array_unique($loaders)),
            files: $files,
            platform: $platform,
        );
    }

    private function matchesProject(ProviderProject $project, ?string $gameVersion, ?string $loader): bool
    {
        if ($gameVersion !== null && $gameVersion !== '' && $project->gameVersions !== []
            && ! in_array($gameVersion, $project->gameVersions, true)) {
            return false;
        }
        $loader = $this->normalizeLoader($loader);
        if ($loader === 'bungee') {
            $loader = 'waterfall';
        }
        if ($loader !== null && $project->loaders !== [] && ! in_array($loader, $project->loaders, true)) {
            return false;
        }

        return true;
    }

    private function matchesVersion(ProviderVersion $version, ?string $gameVersion, ?string $loader, ?string $platform): bool
    {
        if ($gameVersion !== null && $gameVersion !== '' && $version->gameVersions !== []
            && ! in_array($gameVersion, $version->gameVersions, true)) {
            return false;
        }
        if ($platform !== null && $version->files === []) {
            return false;
        }
        $requestedLoader = $this->normalizeLoader($loader ?? $platform) ?? '';
        if ($requestedLoader === 'bungee') {
            $requestedLoader = 'waterfall';
        }
        if ($requestedLoader !== '' && $version->loaders !== [] && ! in_array($requestedLoader, $version->loaders, true)) {
            return false;
        }

        return true;
    }

    private function apiPlatform(?string $platform): ?string
    {
        $platform = $this->normalizePlatform($platform);

        return $platform !== null ? mb_strtoupper($platform) : null;
    }

    private function platformForLoader(?string $loader): ?string
    {
        return match ($this->normalizeLoader($loader)) {
            'paper' => 'paper',
            'velocity' => 'velocity',
            'waterfall', 'bungee' => 'waterfall',
            default => null,
        };
    }

    private function normalizePlatform(?string $platform): ?string
    {
        if ($platform === null) {
            return null;
        }
        $normalized = mb_strtolower(trim($platform));
        if ($normalized === '') {
            return null;
        }
        if (! in_array(mb_strtoupper($normalized), self::PLATFORMS, true)) {
            throw new ProviderException('Unknown Hangar platform.', 422);
        }

        return $normalized;
    }

    private function normalizeLoader(?string $loader): ?string
    {
        if ($loader === null) {
            return null;
        }
        $normalized = mb_strtolower(trim($loader));

        return $normalized === '' ? null : $normalized;
    }

    /** @return list<string> */
    private function dependenciesForPlatform(array $data, string $platform): array
    {
        $dependencies = is_array($data['platformDependencies'] ?? null) ? $data['platformDependencies'] : [];
        foreach ($dependencies as $name => $versions) {
            if (mb_strtolower((string) $name) === $platform) {
                return $this->strings($versions);
            }
        }

        return [];
    }
}
