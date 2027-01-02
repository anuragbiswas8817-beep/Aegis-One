<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 AegisOne
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Services\Updater;

use App\App;
use App\Cache\Cache;

/**
 * Update checks straight from the GitHub repository.
 *
 * Panel releases are tagged `panel-vX.Y.Z`, Wings releases `wings-vX.Y.Z`
 * (the same tags the Docker images and Wings binaries are published from).
 * This replaces the old update.aegisone.org update server, which never
 * resolved in production.
 */
final class GitHubUpdateService
{
    private const DEFAULT_REPO = 'anuragbiswas8817-beep/Aegis-One';
    private const CACHE_MINUTES = 60;
    private const FAILURE_CACHE_MINUTES = 5;
    /**
     * Last successful response, kept for a week so a GitHub outage or an
     * unauthenticated API rate-limit never blanks the version UI once
     * releases are known (stale data beats "Unknown" everywhere).
     */
    private const LASTGOOD_CACHE_MINUTES = 10080;

    public static function repo(): string
    {
        $repo = trim((string) App::env('GITHUB_UPDATE_REPO', ''));
        $repo = trim($repo, '/');

        return $repo !== '' ? $repo : self::DEFAULT_REPO;
    }

    public static function token(): string
    {
        foreach (['GITHUB_UPDATE_TOKEN', 'GITHUB_TOKEN'] as $key) {
            $value = trim((string) App::env($key, ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Raw GitHub release objects for the repository, newest first.
     * Cached for an hour; failures are negatively cached for five minutes so
     * a GitHub outage cannot turn every dashboard load into an API call.
     * When a fetch fails, the last successful response (kept for a week) is
     * served instead of nothing, so transient rate-limits/outages degrade
     * to slightly stale versions rather than "Unknown".
     *
     * @return list<array<string, mixed>>
     */
    public static function releases(int $perPage = 50): array
    {
        $perPage = max(1, min(100, $perPage));
        $cacheKey = 'github_releases_' . md5(self::repo()) . '_' . $perPage;
        $lastGoodKey = $cacheKey . '_lastgood';

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $lastGood = Cache::get($lastGoodKey);
        $lastGood = is_array($lastGood) ? $lastGood : [];

        if (Cache::get($cacheKey . '_failed') !== null) {
            return $lastGood;
        }

        $decoded = self::fetchJson('/repos/' . self::repo() . '/releases?per_page=' . $perPage);
        $list = [];
        if (is_array($decoded)) {
            foreach ($decoded as $release) {
                if (is_array($release) && isset($release['tag_name'])) {
                    $list[] = $release;
                }
            }
        }

        if ($list !== []) {
            Cache::put($cacheKey, $list, self::CACHE_MINUTES);
            Cache::put($lastGoodKey, $list, self::LASTGOOD_CACHE_MINUTES);
            Cache::forget($cacheKey . '_failed');
        } else {
            Cache::put($cacheKey . '_failed', 1, self::FAILURE_CACHE_MINUTES);

            return $lastGood;
        }

        return $list;
    }

    /**
     * Newest panel release for a channel, normalized for the dashboard.
     * Stable channels skip prereleases; dev/beta/canary take the newest
     * panel-v* tag (prereleases included), falling back to the rolling
     * nightly prerelease.
     *
     * @return array<string, mixed>|null
     */
    public static function latestPanel(string $channel): ?array
    {
        $channel = strtolower(trim($channel)) ?: 'stable';
        $wantPrerelease = in_array($channel, ['dev', 'development', 'beta', 'canary', 'nightly'], true);

        $best = null;
        $bestVersion = null;
        foreach (self::releases() as $release) {
            $tag = (string) $release['tag_name'];
            if (!str_starts_with($tag, 'panel-v') || !empty($release['draft'])) {
                continue;
            }
            if (!$wantPrerelease && !empty($release['prerelease'])) {
                continue;
            }
            $version = self::stripVersionPrefix($tag);
            if ($best === null || version_compare($version, (string) $bestVersion, '>')) {
                $best = $release;
                $bestVersion = $version;
            }
        }
        if ($best !== null) {
            return self::normalize($best, $wantPrerelease ? 'development' : 'stable');
        }

        if ($wantPrerelease) {
            foreach (self::releases() as $release) {
                if ((string) $release['tag_name'] === 'aegisone-nightly' && empty($release['draft'])) {
                    return self::normalize($release, 'development');
                }
            }
        }

        return null;
    }

    /**
     * A single panel release by version (any of `2.0.14`, `v2.0.14`, `panel-v2.0.14`).
     *
     * @return array<string, mixed>|null
     */
    public static function panelReleaseByVersion(string $version): ?array
    {
        $stripped = self::stripVersionPrefix($version);
        if ($stripped === '' || strcasecmp($stripped, 'unknown') === 0) {
            return null;
        }

        $tags = array_values(array_unique(array_filter([
            'panel-v' . $stripped,
            'v' . $stripped,
            trim($version),
        ])));

        foreach (self::releases() as $release) {
            if (in_array((string) $release['tag_name'], $tags, true)) {
                return self::normalize($release, !empty($release['prerelease']) ? 'development' : 'stable');
            }
        }

        foreach ($tags as $tag) {
            $release = self::fetchJson('/repos/' . self::repo() . '/releases/tags/' . rawurlencode($tag));
            if (is_array($release) && isset($release['tag_name']) && empty($release['draft'])) {
                return self::normalize($release, !empty($release['prerelease']) ? 'development' : 'stable');
            }
        }

        return null;
    }

    /**
     * Newest Wings release (wings-v* tags), normalized like the panel shape.
     *
     * @return array<string, mixed>|null
     */
    public static function latestWings(): ?array
    {
        $best = null;
        $bestVersion = null;
        foreach (self::releases() as $release) {
            $tag = (string) $release['tag_name'];
            if (!str_starts_with($tag, 'wings-v') || !empty($release['draft']) || !empty($release['prerelease'])) {
                continue;
            }
            $version = self::stripVersionPrefix($tag);
            if ($best === null || version_compare($version, (string) $bestVersion, '>')) {
                $best = $release;
                $bestVersion = $version;
            }
        }

        return $best !== null ? self::normalize($best, 'stable') : null;
    }

    /** Latest Wings version without any prefix (`1.12.6`), or null when unknown. */
    public static function latestWingsVersion(): ?string
    {
        $latest = self::latestWings();

        return $latest !== null ? (string) $latest['version'] : null;
    }

    /** `panel-v2.0.14` / `wings-v1.12.6` / `v1.2.3` → `2.0.14` (nightly tags pass through). */
    public static function stripVersionPrefix(string $tag): string
    {
        $tag = (string) preg_replace('/^(panel|wings)-/i', '', trim($tag));

        return ltrim($tag, 'vV');
    }

    /**
     * Normalize a raw GitHub release into the shape the dashboard mapper
     * (DashboardController::mapUpdateReleasePayload) expects.
     *
     * @param array<string, mixed> $release
     * @return array<string, mixed>
     */
    public static function normalize(array $release, string $type): array
    {
        $body = (string) ($release['body'] ?? '');
        $name = (string) ($release['name'] ?? '');

        return [
            'id' => isset($release['id']) ? (int) $release['id'] : null,
            'version' => self::stripVersionPrefix((string) ($release['tag_name'] ?? '')) ?: 'unknown',
            'type' => $type,
            'release_name' => $name !== '' ? $name : (string) ($release['tag_name'] ?? 'Unknown Release'),
            'description' => $body,
            'github_html_url' => isset($release['html_url']) ? (string) $release['html_url'] : null,
            'published_at' => isset($release['published_at']) ? (string) $release['published_at'] : null,
            // GitHub has no security flag; mirror the CLI changelog heuristic.
            'is_security_release' => stripos($name . ' ' . $body, 'security') !== false,
            'min_supported_php' => null,
            'max_supported_php' => null,
            'changelog_added' => [],
            'changelog_fixed' => [],
            'changelog_improved' => [],
            'changelog_updated' => [],
            'changelog_removed' => [],
        ];
    }

    /**
     * @return array<string, mixed>|list<array<string, mixed>>|null
     */
    private static function fetchJson(string $path): ?array
    {
        $url = 'https://api.github.com' . $path;
        $headers = [
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        $token = self::token();
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true,
                'user_agent' => 'AegisOne-Updater/' . (defined('APP_VERSION') ? APP_VERSION : 'unknown'),
                'header' => implode("\r\n", $headers) . "\r\n",
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            $error = error_get_last();
            App::getInstance(true)->getLogger()->warning(
                'GitHub update check failed for ' . $url . ': ' . ($error['message'] ?? 'unknown error'),
            );

            return null;
        }

        $decoded = json_decode($response, true);

        return is_array($decoded) ? $decoded : null;
    }
}
