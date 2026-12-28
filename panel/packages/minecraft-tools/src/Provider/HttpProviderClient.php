<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use JsonException;

/** Shared HTTP behavior for public provider APIs. */
abstract class HttpProviderClient implements ProviderClient
{
    public function __construct(protected readonly int $timeout = 15) {}

    public function isConfigured(): bool
    {
        return true;
    }

    /** @param array<string, mixed> $query @param array<string, string> $headers @return array<mixed> */
    protected function request(string $method, string $url, array $query = [], array $headers = []): array
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'Aegis-One-MinecraftTools/0.1 (https://aegisone.io)',
                ...$headers,
            ])->timeout($this->timeout)
                ->connectTimeout(min(5, $this->timeout))
                ->withoutRedirecting()
                ->withOptions(['verify' => true])
                ->send($method, $url, ['query' => $query]);
        } catch (ConnectionException|RequestException $exception) {
            $status = $exception instanceof RequestException ? $exception->response?->status() : null;
            throw $this->exceptionForStatus($status);
        }

        if ($response->status() >= 400) {
            throw $this->exceptionForStatus($response->status());
        }

        try {
            $data = $response->json();
        } catch (JsonException) {
            throw new ProviderException('The provider returned invalid JSON.', 502);
        }
        if (! is_array($data)) {
            throw new ProviderException('The provider returned an unexpected JSON shape.', 502);
        }

        return $data;
    }

    private function exceptionForStatus(?int $status): ProviderException
    {
        return match ($status) {
            404 => new ProviderException('The requested provider project or version was not found.', 404),
            429 => new ProviderException('The provider rate limit was reached. Try again later.', 429),
            401, 403 => new ProviderException('The provider rejected the extension credentials or request.', 502),
            default => new ProviderException('The provider request failed. Try again later.', 502),
        };
    }

    /** @return list<mixed> */
    protected function items(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return [];
        }

        return array_values($value);
    }

    /** @return list<string> */
    protected function strings(mixed $value): array
    {
        if (is_scalar($value)) {
            $value = [$value];
        }
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            fn (mixed $item): ?string => is_scalar($item) ? trim((string) $item) : null,
            $value,
        ), fn (?string $item): bool => $item !== null && $item !== '')));
    }

    protected function text(mixed $value, int $max = 500): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim((string) $value), 0, $max);
    }

    protected function channel(mixed $value): string
    {
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            return match ((int) $value) {
                1 => 'release',
                2 => 'beta',
                3 => 'alpha',
                default => 'unknown',
            };
        }

        return is_string($value) ? mb_strtolower($value) : 'unknown';
    }
}
