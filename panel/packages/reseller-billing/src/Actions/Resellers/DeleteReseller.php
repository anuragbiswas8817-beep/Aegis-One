<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Resellers;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\DeletesResellers;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerClient;
use Illuminate\Support\Facades\DB;

final readonly class DeleteReseller implements DeletesResellers
{
    public function __construct(private ChecksResellerPools $pools) {}

    public function delete(Reseller $reseller): void
    {
        $this->pools->lock($reseller, function () use ($reseller): void {
            DB::transaction(function () use ($reseller): void {
                $reseller = Reseller::query()->lockForUpdate()->findOrFail($reseller->getKey());
                if (ResellerClient::query()->where('reseller_id', $reseller->id)->exists()) {
                    throw new DisplayException('Move or remove this reseller’s clients before deleting it.');
                }
                if (Server::query()->where('reseller_id', $reseller->id)->exists()) {
                    throw new DisplayException('Move or remove this reseller’s servers before deleting it.');
                }
                if ($reseller->serverSuspensions()->exists()) {
                    throw new DisplayException('Clear stale server suspension records before deleting this reseller.');
                }

                $reseller->delete();
            });
        });
    }
}
