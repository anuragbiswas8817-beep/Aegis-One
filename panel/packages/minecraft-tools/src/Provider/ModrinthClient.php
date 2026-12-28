<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;

final class ModrinthClient extends HttpProviderClient
{
    private const string BASE = 'https://api.modrinth.com/v2';
    private const int PAGE_SIZE = 20;
    private const array LOADERS = ['paper', 'spigot', 'bukkit', 'forge', 'fabric', 'quilt', 'neoforge', 'bungee', 'velocity', 'sponge'];

    private DownloadUrlResolver $resolver;

    public function __construct(int $timeout = 15, ?DownloadUrlResolver $resolver = null)
    {
        parent::__construct($timeout);
        $this->resolver = $resolver ?? new DownloadUrlResolver(timeout: $timeout);
    }

    public function id(): string { return 'modrinth'; }
    public function name(): string { return 'Modrinth'; }
    public function description(): string { return 'Mods, plugins, datapacks, and resource packs from Modrinth.'; }

    public function search(string $query, ?string $gameVersion, ?string $loader, int $page): array
    {
        $facets = [];
        if ($loader !== null && $loader !== '') {
            $facets[] = ['categories:'.$loader];
        }
        if ($gameVersion !== null && $gameVersion !== '') {
            $facets[] = ['versions:'.$gameVersion];
        }
        $params = [
            'query' => $query,
            'index' => 'relevance',
            'limit' => self::PAGE_SIZE,
            'offset' => ($page - 1) * self::PAGE_SIZE,
        ];
        if ($facets !== []) {
            $params['facets'] = json_encode($facets, JSON_THROW_ON_ERROR);
        }
        $data = $this->request('GET', self::BASE.'/search', $params);
        $items = [];
        $offset = ($page - 1) * self::PAGE_SIZE;
        $total = is_numeric($data['total_hits'] ?? null) ? (int) $data['total_hits'] : null;
        foreach ($this->items($data['hits'] ?? []) as $hit) {
            if (is_array($hit)) {
                $items[] = $this->projectFromSearch($hit);
            }
        }

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'total' => $total,
                'has_more' => $total !== null ? $offset + count($items) < $total : count($items) === self::PAGE_SIZE,
            ],
        ];
    }

    public function versions(string $project, ?string $gameVersion, ?string $loader, ?string $platform, int $page): array
    {
        $projectModel = $this->project($project);
        $loader ??= $this->loaderForPlatform($platform);
        $params = [];
        if ($gameVersion !== null && $gameVersion !== '') {
            $params['game_versions'] = json_encode([$gameVersion], JSON_THROW_ON_ERROR);
        }
        if ($loader !== null && $loader !== '') {
            $params['loaders'] = json_encode([$loader], JSON_THROW_ON_ERROR);
        }
        $data = $this->request('GET', self::BASE.'/project/'.rawurlencode($projectModel->id).'/version', $params);
        $all = [];
        foreach ($this->items($data) as $version) {
            if (is_array($version)) {
                $all[] = $this->versionFromResponse($projectModel, $version);
            }
        }
        $offset = ($page - 1) * self::PAGE_SIZE;
        $items = array_slice($all, $offset, self::PAGE_SIZE);

        return [
            'project' => $projectModel,
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'total' => count($all),
                'has_more' => count($all) > $offset + self::PAGE_SIZE,
            ],
        ];
    }

    public function project(string $project): ProviderProject
    {
        $data = $this->request('GET', self::BASE.'/project/'.rawurlencode($project));
        if (! is_array($data)) {
            throw new ProviderException('Modrinth returned an invalid project.', 502);
        }

        return $this->projectFromResponse($data, $project);
    }

    public function version(string $project, string $version, ?string $platform = null): ProviderVersion
    {
        $projectModel = $this->project($project);
        $data = $this->request('GET', self::BASE.'/version/'.rawurlencode($version));
        if (! is_array($data) || (string) ($data['project_id'] ?? '') !== $projectModel->id) {
            throw new ProviderException('The version does not belong to the requested project.', 404);
        }
        $model = $this->versionFromResponse($projectModel, $data);
        $loader = $this->loaderForPlatform($platform);
        if ($loader !== null && $model->loaders !== [] && ! in_array($loader, $model->loaders, true)) {
            throw new ProviderException('This version does not support the requested platform.', 422);
        }

        return $model;
    }

    public function download(string $project, string $version, ?string $file = null, ?string $platform = null): DownloadPlan
    {
        $model = $this->version($project, $version, $platform);
        $selected = $model->selectFile($file);
        if ($selected->size === null || $selected->size < 1 || $selected->downloadUrl === null) {
            throw new ProviderException('Modrinth did not provide a verifiable file size and download URL.', 422);
        }
        $resolved = $this->resolver->resolve(
            $selected->downloadUrl,
            ['cdn.modrinth.com', 'api.modrinth.com'],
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

    private function projectFromSearch(array $hit): ProviderProject
    {
        $slug = $this->text($hit['slug'] ?? null, 255);
        $type = $this->text($hit['project_type'] ?? 'mod', 32);
        if (! in_array($type, ['mod', 'plugin', 'datapack', 'resourcepack', 'shader', 'modpack'], true)) {
            $type = 'mod';
        }
        $categories = $this->strings($hit['categories'] ?? []);

        return new ProviderProject(
            id: $this->text($hit['project_id'] ?? null, 255),
            slug: $slug,
            name: $this->text($hit['title'] ?? $slug, 255),
            summary: $this->text($hit['description'] ?? null),
            url: 'https://modrinth.com/'.$type.'/'.rawurlencode($slug),
            loaders: array_values(array_intersect($categories, self::LOADERS)),
            gameVersions: $this->strings($hit['versions'] ?? $hit['game_versions'] ?? []),
        );
    }

    private function projectFromResponse(array $data, string $requested): ProviderProject
    {
        $slug = $this->text($data['slug'] ?? $requested, 255);
        $type = $this->text($data['project_type'] ?? 'mod', 32);
        if (! in_array($type, ['mod', 'plugin', 'datapack', 'resourcepack', 'shader', 'modpack'], true)) {
            $type = 'mod';
        }
        $categories = $this->strings($data['categories'] ?? []);

        return new ProviderProject(
            id: $this->text($data['id'] ?? $data['project_id'] ?? $requested, 255),
            slug: $slug,
            name: $this->text($data['title'] ?? $data['name'] ?? $slug, 255),
            summary: $this->text($data['description'] ?? null),
            url: 'https://modrinth.com/'.$type.'/'.rawurlencode($slug),
            loaders: array_values(array_intersect($this->strings($data['loaders'] ?? $categories), self::LOADERS)),
            gameVersions: $this->strings($data['game_versions'] ?? []),
        );
    }

    private function versionFromResponse(ProviderProject $project, array $data): ProviderVersion
    {
        $files = [];
        foreach ($this->items($data['files'] ?? []) as $file) {
            if (! is_array($file)) {
                continue;
            }
            $hashes = [];
            $fileHashes = is_array($file['hashes'] ?? null) ? $file['hashes'] : [];
            foreach ($fileHashes as $algorithm => $value) {
                if (is_string($algorithm) && is_scalar($value) && $value !== '') {
                    $hashes[] = ['algorithm' => mb_strtolower($algorithm), 'value' => (string) $value];
                }
            }
            $size = isset($file['size']) && is_numeric($file['size']) ? (int) $file['size'] : null;
            $name = $this->text($file['filename'] ?? null, 255);
            $files[] = new ProviderFile(
                id: $this->text($file['id'] ?? $name, 255),
                name: $name,
                size: $size !== null && $size > 0 ? $size : null,
                hashes: $hashes,
                primary: (bool) ($file['primary'] ?? false),
                downloadUrl: is_string($file['url'] ?? null) ? $file['url'] : null,
            );
        }

        return new ProviderVersion(
            project: $project,
            id: $this->text($data['id'] ?? null, 255),
            name: $this->text($data['name'] ?? $data['version_number'] ?? null, 255),
            channel: $this->text($data['version_type'] ?? 'unknown', 32),
            publishedAt: is_string($data['date_published'] ?? null) ? $data['date_published'] : null,
            gameVersions: $this->strings($data['game_versions'] ?? []),
            loaders: array_values(array_map('mb_strtolower', $this->strings($data['loaders'] ?? []))),
            files: $files,
        );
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
}
