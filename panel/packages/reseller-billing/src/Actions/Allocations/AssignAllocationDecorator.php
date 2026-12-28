<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Allocations;

use AegisOne\Contracts\Allocations\AssignsAllocations;
use AegisOne\Models\Allocation;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class AssignAllocationDecorator implements AssignsAllocations
{
    public function __construct(
        private AssignsAllocations $inner,
        private ChecksResellerPools $pools,
    ) {}

    public function assign(Server $server): Allocation
    {
        $resellerId = $server->getAttribute('reseller_id');
        if ($resellerId === null) {
            return $this->inner->assign($server);
        }
        $reseller = Reseller::query()->findOrFail($resellerId);

        return $this->pools->lock($reseller, function () use ($server, $reseller): Allocation {
            $this->pools->assertFeatureCapacity($reseller, 'allocations');

            return $this->inner->assign($server);
        });
    }
}
