<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Backups;

use AegisOne\Contracts\Backups\InitiatesBackups;
use AegisOne\Models\Backup;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class InitiateBackupDecorator implements InitiatesBackups
{
    public function __construct(
        private InitiatesBackups $inner,
        private ChecksResellerPools $pools,
    ) {}

    public function setIsLocked(bool $isLocked): self
    {
        $this->inner->setIsLocked($isLocked);

        return $this;
    }

    public function setIgnoredFiles(?array $ignored): self
    {
        $this->inner->setIgnoredFiles($ignored);

        return $this;
    }

    public function initiate(Server $server, ?string $name = null, bool $override = false): Backup
    {
        $resellerId = $server->getAttribute('reseller_id');
        if ($resellerId === null) {
            return $this->inner->initiate($server, $name, $override);
        }
        $reseller = Reseller::query()->findOrFail($resellerId);

        return $this->pools->lock($reseller, function () use ($server, $name, $override, $reseller): Backup {
            // A backup override rotates old rows only after Wings accepts the new backup;
            // conservatively require capacity for the new row before starting that process.
            $this->pools->assertFeatureCapacity($reseller, 'backups');

            return $this->inner->initiate($server, $name, $override);
        });
    }
}
