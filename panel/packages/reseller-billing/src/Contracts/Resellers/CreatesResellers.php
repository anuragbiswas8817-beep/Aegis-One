<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Contracts\Resellers;

use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Throwable;

interface CreatesResellers
{
    /** @param array<string, mixed> $input */
    public function create(array $input): Reseller;
}
