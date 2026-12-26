<?php

declare(strict_types=1);

namespace AegisOne\Services\Helpers;

use Carbon\CarbonImmutable;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use AegisOne\Exceptions\Service\Helper\CdnVersionFetchingException;

class SoftwareVersionService
{
    public const string VERSION_CACHE_KEY = 'aegisone:versioning_data';

    public const string RELEASES_URL = 'https://api.github.com/repos/anuragbiswas8817-beep/Aegis-One/releases?per_page=100';

    /** @var SoftwareVersionData|null */
    private ?array $result = null;

    /**
     * SoftwareVersionService constructor.
     */
    public function __construct(
        protected CacheRepository $cache,
        protected Client $client,
    ) {}

    /**
     * Get the latest stable Panel version from GitHub Releases.
     */
    public function getPanel(): string
    {
        return $this->versionData()['panel'] ?? 'error';
    }

    /**
     * Get the latest stable Wings version from GitHub Releases.
     */
    public function getDaemon(): string
    {
        return $this->versionData()['wings'] ?? 'error';
    }

    /**
     * Get the URL to the discord server.
     */
    public function getDiscord(): string
    {
        return $this->versionData()['discord'] ?? 'https://aegisone.io/discord';
    }

    /**
     * Get the URL for donations.
     */
    public function getDonations(): string
    {
        return $this->versionData()['donations'] ?? 'https://github.com/sponsors/matthewpi';
    }

    /**
     * Determine if the current version of the panel is the latest.
     */
    public function isLatestPanel(): bool
    {
        $version = config()->string('app.version');
        if ($version === 'canary') {
            return true;
        }

        return version_compare($version, $this->getPanel()) >= 0;
    }

    /**
     * Keeps the versioning cache up-to-date with the monorepo's GitHub releases.
     *
     * @return SoftwareVersionData
     */
    protected function versionData(): array
    {
        $this->result ??= $this->cacheVersionData();

        return $this->result;
    }

    /**
     * @return SoftwareVersionData
     */
    protected function cacheVersionData(): array
    {
        $url = config()->string('aegisone.releases.url', self::RELEASES_URL);
        if ($url === '') {
            $url = self::RELEASES_URL;
        }
        $cacheTime = config()->integer('aegisone.releases.cache_time', 60);
        $cached = $this->cache->remember(self::VERSION_CACHE_KEY, CarbonImmutable::now()->addMinutes($cacheTime), function () use ($url): array {
            try {
                $response = $this->client->request('GET', $url, [
                    'timeout' => 5,
                    'connect_timeout' => 2,
                    'headers' => [
                        'Accept' => 'application/vnd.github+json',
                        'X-GitHub-Api-Version' => '2022-11-28',
                    ],
                ]);

                if ($response->getStatusCode() === 200) {
                    $data = json_decode($response->getBody()->__toString(), true, flags: JSON_THROW_ON_ERROR);

                    return is_array($data) ? $data : [];
                }

                throw new CdnVersionFetchingException;
            } catch (Exception) {
                return [];
            }
        });

        return $this->normalizeVersionData($cached);
    }

    /**
     * @return SoftwareVersionData
     */
    private function normalizeVersionData(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        // GitHub returns a list of releases; older mirrors may still return the
        // flat panel/wings/discord/donations object used by the original API.
        if (array_is_list($value)) {
            return $this->normalizeReleases($value);
        }

        $normalized = [];
        foreach (['panel', 'wings', 'discord', 'donations'] as $key) {
            $item = $value[$key] ?? null;
            if (is_string($item)) {
                $normalized[$key] = $item;
            }
        }

        return $normalized;
    }

    /**
     * Select the newest stable release containing an artifact for each component.
     *
     * @param  list<mixed>  $releases
     * @return array{panel?: string, wings?: string}
     */
    private function normalizeReleases(array $releases): array
    {
        $normalized = [];
        foreach (['panel', 'wings'] as $component) {
            $pattern = $component === 'panel'
                ? '/^(?:panel-)?v?([0-9]+\\.[0-9]+\\.[0-9]+)$/'
                : '/^(?:wings-)?v?([0-9]+\\.[0-9]+\\.[0-9]+)$/';
            $latest = null;

            foreach ($releases as $release) {
                if (! is_array($release) || ! empty($release['draft']) || ! empty($release['prerelease'])) {
                    continue;
                }

                $tag = $release['tag_name'] ?? null;
                if (! is_string($tag) || preg_match($pattern, $tag, $matches) !== 1) {
                    continue;
                }

                $assets = $release['assets'] ?? [];
                if (! is_array($assets)) {
                    continue;
                }
                $names = [];
                foreach ($assets as $asset) {
                    $name = is_array($asset) ? ($asset['name'] ?? null) : null;
                    if (is_string($name)) {
                        $names[] = $name;
                    }
                }
                $hasArtifact = $component === 'panel'
                    ? in_array('panel.tar.gz', $names, true)
                    : in_array('wings_linux_amd64', $names, true) || in_array('wings_linux_arm64', $names, true);

                if ($hasArtifact && ($latest === null || version_compare($matches[1], $latest, '>'))) {
                    $latest = $matches[1];
                }
            }

            if ($latest !== null) {
                $normalized[$component] = $latest;
            }
        }

        return $normalized;
    }
}
