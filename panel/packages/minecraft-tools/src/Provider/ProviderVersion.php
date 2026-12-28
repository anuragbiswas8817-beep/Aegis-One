<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

use InvalidArgumentException;

/** A provider-neutral release and its selectable files. */
final readonly class ProviderVersion
{
    /**
     * @param list<string> $gameVersions
     * @param list<string> $loaders
     * @param list<ProviderFile> $files
     */
    public function __construct(
        public ProviderProject $project,
        public string $id,
        public string $name,
        public string $channel,
        public ?string $publishedAt,
        public array $gameVersions = [],
        public array $loaders = [],
        public array $files = [],
        public ?string $platform = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'channel' => $this->channel,
            'published_at' => $this->publishedAt,
            'game_versions' => array_values($this->gameVersions),
            'loaders' => array_values($this->loaders),
            'platform' => $this->platform,
            'files' => array_map(fn (ProviderFile $file): array => $file->toArray(), $this->files),
        ];
    }

    /** Select exactly one unambiguous file, never merely the first provider result. */
    public function selectFile(?string $fileName = null, ?string $platform = null): ProviderFile
    {
        $files = array_values(array_filter(
            $this->files,
            fn (ProviderFile $file): bool => ($fileName === null || $file->name === $fileName)
                && ($platform === null || $file->platform === null || $file->platform === $platform),
        ));

        if ($files === []) {
            throw new InvalidArgumentException('The requested file is not available for this version and platform.');
        }

        if (count($files) === 1) {
            return $files[0];
        }

        $primary = array_values(array_filter($files, fn (ProviderFile $file): bool => $file->primary));
        if (count($primary) === 1) {
            return $primary[0];
        }

        throw new InvalidArgumentException('This version has multiple files; choose a file explicitly.');
    }
}
