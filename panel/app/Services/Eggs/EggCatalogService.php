<?php

declare(strict_types=1);

namespace AegisOne\Services\Eggs;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use AegisOne\Data\EggCatalogEntry;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EggCatalogService
{
    public const string INDEX_URL = 'https://eggs.pterodactyl.io/api/eggs.json';

    private const string CACHE_KEY = 'egg_catalog:pterodactyl:v1';
    private const string STALE_CACHE_KEY = 'egg_catalog:pterodactyl:stale';
    private const int CACHE_SECONDS = 3600;

    /** @return list<EggCatalogEntry> */
    public function all(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_string($cached)) {
            try {
                return EggCatalogEntry::listFromJson($cached);
            } catch (HttpException) {
                Cache::forget(self::CACHE_KEY);
            }
        }

        try {
            $contents = $this->downloadUrl(self::INDEX_URL);
            $entries = EggCatalogEntry::listFromJson($contents);
        } catch (HttpException $exception) {
            $stale = Cache::get(self::STALE_CACHE_KEY);
            if (is_string($stale)) {
                try {
                    return EggCatalogEntry::listFromJson($stale);
                } catch (HttpException) {
                    // Ignore an invalid stale copy and report the refresh failure.
                }
            }

            throw $exception;
        }

        Cache::put(self::CACHE_KEY, $contents, self::CACHE_SECONDS);
        Cache::forever(self::STALE_CACHE_KEY, $contents);

        return $entries;
    }

    public function refresh(): void
    {
        // Keep the last valid copy so a failed refresh can still serve the catalog.
        Cache::forget(self::CACHE_KEY);
    }

    public function download(EggCatalogEntry $entry): string
    {
        return $this->downloadUrl($entry->downloadUrl());
    }

    private function downloadUrl(string $url): string
    {
        try {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(10)->withoutRedirecting()->get($url);
        } catch (ConnectionException $connectionException) {
            throw new HttpException(502, 'Could not reach the Pterodactyl egg catalog. Please try again.', $connectionException);
        }

        throw_unless($response->successful(), HttpException::class, 502, 'Could not download from the Pterodactyl egg catalog. Please try again.');

        return $response->body();
    }
}
