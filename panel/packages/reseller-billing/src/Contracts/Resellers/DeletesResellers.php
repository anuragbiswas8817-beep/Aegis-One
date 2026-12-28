<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Contracts\Resellers;

use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Throwable;

interface DeletesResellers
{
    /** @throws Throwable */
    public function delete(Reseller $reseller): void;
}
