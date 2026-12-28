<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use AegisOne\Services\Extensions\ExtensionRepository;

/** Registry and settings boundary for all provider clients. */
final class ProviderManager
{
    /** @var array<string, ProviderClient> */
    private array $clients;

    public function __construct(ExtensionRepository $extensions)
    {
        $settings = $extensions->settings('minecraft-tools');
        $timeout = $settings->get('provider_timeout', 15);
        $timeout = is_numeric($timeout) ? (int) $timeout : 15;
        $timeout = max(5, min(60, $timeout));
        $key = $settings->get('curseforge_api_key', '');
        $key = is_string($key) ? trim($key) : '';

        $this->clients = [
            'modrinth' => new ModrinthClient($timeout),
            'curseforge' => new CurseForgeClient($key, $timeout),
            'spiget' => new SpigetClient($timeout),
            'hangar' => new HangarClient($timeout),
        ];
    }

    public function get(string $id): ProviderClient
    {
        $client = $this->clients[$id] ?? null;
        if (! $client instanceof ProviderClient) {
            throw new ProviderException('Unknown Minecraft provider.', 404);
        }
        if (! $client->isConfigured()) {
            throw new ProviderException($client->name().' is not configured. An administrator must add its credentials.', 422);
        }

        return $client;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return array_map(fn (ProviderClient $client): array => [
            'id' => $client->id(),
            'name' => $client->name(),
            'description' => $client->description(),
            'configured' => $client->isConfigured(),
            'capabilities' => ['search', 'versions', 'download'],
        ], array_values($this->clients));
    }
}
