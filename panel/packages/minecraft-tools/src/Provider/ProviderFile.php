<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

/** Metadata for one downloadable file. The download URL is deliberately not serialized. */
final readonly class ProviderFile
{
    /**
     * @param list<array{algorithm: string, value: string}> $hashes
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?int $size,
        public array $hashes = [],
        public bool $primary = false,
        public ?string $platform = null,
        public ?string $downloadUrl = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'size' => $this->size,
            'hashes' => array_values($this->hashes),
            'primary' => $this->primary,
            'platform' => $this->platform,
        ];
    }

    /** The strongest hash supplied by the provider, if any. */
    public function preferredHash(): ?array
    {
        $rank = ['sha512' => 4, 'sha256' => 3, 'sha1' => 2, 'md5' => 1];
        $hashes = array_values(array_filter(
            $this->hashes,
            fn (array $hash): bool => isset($rank[$hash['algorithm']], $hash['value']) && $hash['value'] !== '',
        ));
        usort($hashes, fn (array $a, array $b): int => $rank[$b['algorithm']] <=> $rank[$a['algorithm']]);

        return $hashes[0] ?? null;
    }
}
