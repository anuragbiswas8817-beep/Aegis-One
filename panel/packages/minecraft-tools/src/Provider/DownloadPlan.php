<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Provider;

/** Internal, server-side download instruction. It is never returned to the browser. */
final readonly class DownloadPlan
{
    public function __construct(
        public ProviderVersion $version,
        public ProviderFile $file,
        public string $url,
    ) {}
}
