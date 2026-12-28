<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Support;

final readonly class ResolvedDownload
{
    public function __construct(
        public string $url,
        public ?int $size,
        public ?string $fileName,
        public ?string $source = null,
    ) {}
}
