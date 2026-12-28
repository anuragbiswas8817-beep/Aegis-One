<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Contracts\Resellers;

use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Throwable;

interface UpdatesResellers
{
    /** @param array<string, mixed> $input */
    public function update(Reseller $reseller, array $input): Reseller;
}
