<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Contracts\Resellers;

use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Throwable;

interface ManagesResellerSuspension
{
    /** @throws Throwable */
    public function suspend(Reseller $reseller, ?string $reason = null): Reseller;

    /** @throws Throwable */
    public function unsuspend(Reseller $reseller): Reseller;
}
