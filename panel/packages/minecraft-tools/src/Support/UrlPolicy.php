<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

use AegisOneExtensions\MinecraftTools\Provider\ProviderException;

/** HTTPS and destination checks shared by provider download resolution. */
final class UrlPolicy
{
    /** @param list<string>|null $allowedHosts */
    public static function assertHttps(string $url, ?array $allowedHosts = null, bool $resolveHost = false): string
    {
        if (strlen($url) > 8192) {
            throw new ProviderException('The provider returned an invalid download URL.', 422);
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new ProviderException('Only HTTPS provider download URLs are allowed.', 422);
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new ProviderException('The provider download URL contains unsupported credentials or fragments.', 422);
        }
        $port = $parts['port'] ?? 443;
        if ($port !== 443) {
            throw new ProviderException('Provider downloads must use HTTPS port 443.', 422);
        }

        $host = mb_strtolower(rtrim($parts['host'], '.'));
        if (preg_match('/^[a-z0-9.-]+$/D', $host) !== 1) {
            throw new ProviderException('The provider returned an invalid download host.', 422);
        }
        if ($allowedHosts !== null && ! in_array($host, array_map('strtolower', $allowedHosts), true)) {
            throw new ProviderException('The provider download host is not allowed.', 422);
        }
        if ($resolveHost) {
            self::assertPublicHost($host);
        } elseif (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            self::assertPublicIp($host);
        }

        return $url;
    }

    public static function assertPublicHost(string $host): void
    {
        $host = mb_strtolower(rtrim($host, '.'));
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            self::assertPublicIp($host);

            return;
        }

        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        if (! is_array($records) || $records === []) {
            throw new ProviderException('The provider download host could not be resolved safely.', 422);
        }
        $resolved = false;
        foreach ($records as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip)) {
                $resolved = true;
                self::assertPublicIp($ip);
            }
        }
        if (! $resolved) {
            throw new ProviderException('The provider download host did not resolve to an IP address.', 422);
        }
    }

    public static function assertPublicIp(string $ip): void
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new ProviderException('Provider downloads to private or local addresses are refused.', 422);
        }
    }
}
