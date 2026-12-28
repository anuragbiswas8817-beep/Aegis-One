<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use AegisOneExtensions\MinecraftTools\Support\DownloadUrlResolver;

final class SpigetClient extends HttpProviderClient
{
    private const string BASE = 'https://api.spiget.org/v2';
    private const int PAGE_SIZE = 20;

    private DownloadUrlResolver $resolver;

    public function __construct(int $timeout = 15, ?DownloadUrlResolver $resolver = null)
    {
        parent::__construct($timeout);
        $this->resolver = $resolver ?? new DownloadUrlResolver(timeout: $timeout);
    }

    public function id(): string { return 'spiget'; }
    public function name(): string { return 'Spiget'; }
    public function description(): string { return 'Spigot resource metadata and downloads through Spiget.'; }

    public function search(string $query, ?string $gameVersion, ?string $loader, int $page): array
    {
        $query = trim($query);
        $gameVersion = $gameVersion !== null && $gameVersion !== '' ? $gameVersion : null;
        $params = [
            'size' => self::PAGE_SIZE,
            'page' => $page - 1,
        ];
        $combinedFilter = $query !== '' && $gameVersion !== null;
        if ($query !== '') {
            $endpoint = self::BASE.'/search/resources/'.rawurlencode($query);
            $params['field'] = 'name';
        } elseif ($gameVersion !== null) {
            $endpoint = self::BASE.'/resources/for/'.rawurlencode($gameVersion);
            $params['method'] = 'any';
        } else {
            $endpoint = self::BASE.'/resources';
        }

        $data = $this->request('GET', $endpoint, $params);
        $rows = $this->responseRows($data);
        $received = count($rows);
        $items = [];
        foreach ($rows as $resource) {
            if (! is_array($resource)) {
                continue;
            }
            $project = $this->projectFromResponse($resource);
            if ($combinedFilter && ($project->gameVersions === [] || ! in_array($gameVersion, $project->gameVersions, true))) {
                continue;
            }
            $items[] = $project;
        }
        $warning = $loader !== null && $loader !== ''
            ? 'Spiget cannot filter this loader; loader compatibility is not verified.'
            : ($combinedFilter ? 'Spiget text search and game-version filtering were combined locally; compatibility metadata may be incomplete.' : null);

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'has_more' => $received === self::PAGE_SIZE,
            ],
            ...($warning !== null ? ['warning' => $warning] : []),
        ];
    }

    public function versions(string $project, ?string $gameVersion, ?string $loader, ?string $platform, int $page): array
    {
        $projectModel = $this->project($project);
        $data = $this->request('GET', self::BASE.'/resources/'.rawurlencode($projectModel->id).'/versions', [
            'size' => self::PAGE_SIZE,
            'page' => $page - 1,
            'sort' => '-releaseDate',
        ]);
        $rows = $this->items($data);
        $received = count($rows);
        $items = [];
        foreach ($rows as $version) {
            if (! is_array($version)) {
                continue;
            }
            $model = $this->versionFromResponse($projectModel, $version);
            if ($gameVersion !== null && $gameVersion !== '' && $model->gameVersions !== []
                && ! in_array($gameVersion, $model->gameVersions, true)) {
                continue;
            }
            $items[] = $model;
        }

        return [
            'project' => $projectModel,
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PAGE_SIZE,
                'count' => count($items),
                'has_more' => $received === self::PAGE_SIZE,
            ],
            'warning' => 'Spiget game-version filters use available testedVersions metadata; loader and platform compatibility remain unverified.',
        ];
    }

    public function project(string $project): ProviderProject
    {
        $project = trim($project);
        if ($project === '' || ctype_digit($project) === false || (int) $project < 1) {
            throw new ProviderException('Spiget projects must be numeric resource IDs.', 422);
        }
        $data = $this->request('GET', self::BASE.'/resources/'.rawurlencode($project));
        if (! is_array($data)) {
            throw new ProviderException('Spiget returned an invalid resource.', 502);
        }

        return $this->projectFromResponse($data);
    }

    public function version(string $project, string $version, ?string $platform = null): ProviderVersion
    {
        $projectModel = $this->project($project);
        if (ctype_digit($version) === false || $version === '') {
            throw new ProviderException('Spiget versions must be addressed by their numeric version ID.', 422);
        }
        $data = $this->request('GET', self::BASE.'/resources/'.rawurlencode($projectModel->id).'/versions/'.rawurlencode($version));
        if (! is_array($data) || (string) ($data['resource'] ?? $projectModel->id) !== $projectModel->id) {
            throw new ProviderException('The version does not belong to the requested resource.', 404);
        }

        return $this->versionFromResponse($projectModel, $data);
    }

    public function download(string $project, string $version, ?string $file = null, ?string $platform = null): DownloadPlan
    {
        $model = $this->version($project, $version, $platform);
        $selected = $model->selectFile($file);
        $details = $this->request('GET', self::BASE.'/resources/'.rawurlencode($model->project->id));
        if (($details['premium'] ?? false) === true) {
            throw new ProviderException('Premium Spiget resources require an authorized download flow and are refused here.', 422);
        }
        $fileDetails = is_array($details['file'] ?? null) ? $details['file'] : [];
        if (($details['external'] ?? false) === true || ($fileDetails['type'] ?? null) === 'external') {
            throw new ProviderException('Externally hosted Spiget resources are refused; choose a resource hosted by Spiget.', 422);
        }
        $url = self::BASE.'/resources/'.rawurlencode($model->project->id).'/versions/'.rawurlencode($selected->id).'/download';
        // Premium and externally hosted resources never enter this path. The
        // resolver also stops on Spiget's external-source redirect header.
        $resolved = $this->resolver->resolve(
            $url,
            ['api.spiget.org', 'cdn.spiget.org', 'spigotmc.org', 'www.spigotmc.org'],
            $selected->size,
            $selected->name,
            probe: true,
            allowExternalSource: false,
        );
        if (mb_strtolower($resolved->source ?? '') === 'external') {
            throw new ProviderException('Spiget redirected to an external resource; refusing the download.', 422);
        }
        if (($resolved->size ?? 0) < 1) {
            throw new ProviderException('Spiget did not provide a verifiable Content-Length.', 422);
        }
        $resolvedFile = new ProviderFile(
            id: $selected->id,
            name: $resolved->fileName ?? $selected->name,
            size: $resolved->size,
            hashes: $selected->hashes,
            primary: $selected->primary,
            platform: $selected->platform,
            downloadUrl: $resolved->url,
        );

        return new DownloadPlan($model, $resolvedFile, $resolved->url);
    }

    private function projectFromResponse(array $data): ProviderProject
    {
        $id = $this->text($data['id'] ?? null, 255);
        if ($id === '' || ctype_digit($id) === false || (int) $id < 1) {
            throw new ProviderException('Spiget returned a resource without a usable numeric ID.', 502);
        }
        $name = $this->text($data['name'] ?? $id, 255);
        $summary = $this->summary($data);

        return new ProviderProject(
            id: $id,
            slug: $id,
            name: $name,
            summary: $summary,
            url: 'https://www.spigotmc.org/resources/'.rawurlencode($id).'/',
            loaders: [],
            gameVersions: $this->strings($data['testedVersions'] ?? $data['testedVersion'] ?? []),
        );
    }

    /** @return list<mixed> */
    private function responseRows(array $data): array
    {
        // Spiget's /resources/for/{version} endpoint wraps its rows in `match`;
        // the other Spiget list endpoints return a bare list.
        return $this->items(is_array($data['match'] ?? null) ? $data['match'] : $data);
    }

    private function summary(array $data): string
    {
        $tag = $this->text($data['tag'] ?? null);
        if ($tag !== '') {
            return $tag;
        }

        // Spiget documents description as base64-encoded HTML. Do not display
        // that encoded blob (or untrusted markup) as a plain-text summary.
        $encoded = $data['description'] ?? null;
        if (! is_scalar($encoded)) {
            return '';
        }
        $encoded = (string) $encoded;
        if ($encoded === '' || strlen($encoded) > 1000000) {
            return '';
        }
        $decoded = base64_decode($encoded, true);
        if (! is_string($decoded)) {
            return '';
        }

        return $this->text(html_entity_decode(strip_tags($decoded), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function versionFromResponse(ProviderProject $project, array $data): ProviderVersion
    {
        // The live Spiget version routes accept numeric IDs. UUIDs are exposed in
        // metadata, but are not valid path segments on the inspected API routes.
        $id = $this->text($data['id'] ?? null, 255);
        if ($id === '' || ctype_digit($id) === false || (int) $id < 1) {
            throw new ProviderException('Spiget returned a version without a usable numeric ID.', 502);
        }
        $name = $this->text($data['name'] ?? $id, 255);
        $releaseDate = $data['releaseDate'] ?? null;
        $publishedAt = is_numeric($releaseDate) && (int) $releaseDate > 0 ? gmdate('c', (int) $releaseDate) : null;
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? '';
        $base = trim($base, '.-_');
        if ($base === '' || preg_match('/^[A-Za-z0-9]/', $base) !== 1) {
            $base = 'spiget-'.$project->id.'-'.$id;
        }
        $fileName = mb_substr($base, 0, 200).'.jar';

        return new ProviderVersion(
            project: $project,
            id: $id,
            name: $name,
            channel: 'unknown',
            publishedAt: $publishedAt,
            gameVersions: $this->strings($project->gameVersions),
            loaders: [],
            files: [new ProviderFile(
                id: $id,
                name: $fileName,
                size: null,
                primary: true,
            )],
        );
    }
}
