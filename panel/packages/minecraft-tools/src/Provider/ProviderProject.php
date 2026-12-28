<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

/** A provider-neutral project summary. Provider-specific fields never cross this boundary. */
final readonly class ProviderProject
{
    /**
     * @param list<string> $loaders
     * @param list<string> $gameVersions
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public string $summary,
        public string $url,
        public array $loaders = [],
        public array $gameVersions = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'summary' => $this->summary,
            'url' => $this->url,
            'loaders' => array_values($this->loaders),
            'game_versions' => array_values($this->gameVersions),
        ];
    }
}
