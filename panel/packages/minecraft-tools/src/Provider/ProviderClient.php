<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

interface ProviderClient
{
    public function id(): string;

    public function name(): string;

    public function description(): string;

    public function isConfigured(): bool;

    /** @return array{items: list<ProviderProject>, pagination: array<string, mixed>, warning?: string} */
    public function search(string $query, ?string $gameVersion, ?string $loader, int $page): array;

    /** @return array{project: ProviderProject, items: list<ProviderVersion>, pagination: array<string, mixed>, warning?: string} */
    public function versions(string $project, ?string $gameVersion, ?string $loader, ?string $platform, int $page): array;

    public function version(string $project, string $version, ?string $platform = null): ProviderVersion;

    public function download(string $project, string $version, ?string $file = null, ?string $platform = null): DownloadPlan;
}
