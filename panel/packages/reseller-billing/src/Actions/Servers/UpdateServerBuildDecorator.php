<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Servers;

use AegisOne\Contracts\Servers\UpdatesServerBuild;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class UpdateServerBuildDecorator implements UpdatesServerBuild
{
    public function __construct(
        private UpdatesServerBuild $inner,
        private ChecksResellerPools $pools,
    ) {}

    public function update(Server $server, array $input): Server
    {
        $resellerId = $server->getAttribute('reseller_id');
        if ($resellerId === null) {
            return $this->inner->update($server, $input);
        }
        $reseller = Reseller::query()->findOrFail($resellerId);

        return $this->pools->lock($reseller, function () use ($server, $input, $reseller): Server {
            $check = $this->pools->checkServer($reseller, $input, $server, adminOverride: true, overridePools: false);

            return $this->inner->update($server, $check->input);
        });
    }
}
