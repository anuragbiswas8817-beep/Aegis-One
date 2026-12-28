<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Databases;

use AegisOne\Contracts\Databases\CreatesDatabases;
use AegisOne\Models\Database;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class CreateDatabaseDecorator implements CreatesDatabases
{
    public function __construct(
        private CreatesDatabases $inner,
        private ChecksResellerPools $pools,
    ) {}

    public function setValidateDatabaseLimit(bool $validate): self
    {
        $this->inner->setValidateDatabaseLimit($validate);

        return $this;
    }

    public function create(Server $server, array $input): Database
    {
        $resellerId = $server->getAttribute('reseller_id');
        if ($resellerId === null) {
            return $this->inner->create($server, $input);
        }
        $reseller = Reseller::query()->findOrFail($resellerId);

        return $this->pools->lock($reseller, function () use ($server, $input, $reseller): Database {
            $this->pools->assertFeatureCapacity($reseller, 'databases');

            return $this->inner->create($server, $input);
        });
    }
}
