<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Data;

/** The normalized action input and non-fatal warnings for an administrator override. */
final readonly class PoolCheck
{
    /**
     * @param array<string, mixed> $input
     * @param list<string> $warnings
     */
    public function __construct(
        public array $input,
        public array $warnings = [],
    ) {}
}
