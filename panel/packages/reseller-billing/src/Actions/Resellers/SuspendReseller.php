<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Resellers;

use AegisOne\Contracts\Servers\TogglesServerSuspension;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ManagesResellerSuspension;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerServerSuspension;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class SuspendReseller implements ManagesResellerSuspension
{
    public function __construct(
        private TogglesServerSuspension $suspension,
        private ChecksResellerPools $pools,
    ) {}

    public function suspend(Reseller $reseller, ?string $reason = null): Reseller
    {
        return $this->pools->lock($reseller, function () use ($reseller, $reason): Reseller {
            $reseller = Reseller::query()->findOrFail($reseller->getKey());
            $original = [
                'status' => $reseller->status,
                'suspended_at' => $reseller->suspended_at,
                'suspension_reason' => $reseller->suspension_reason,
            ];
            $statusChanged = false;
            $changed = [];

            try {
                if (! $reseller->isSuspended()) {
                    DB::transaction(function () use ($reseller, $reason): void {
                        $reseller->forceFill([
                            'status' => Reseller::STATUS_SUSPENDED,
                            'suspended_at' => now(),
                            'suspension_reason' => $reason,
                        ])->saveOrFail();
                    });
                    $statusChanged = true;
                    $reseller->refresh();
                }

                $servers = Server::query()->where('reseller_id', $reseller->id)->orderBy('id')->get();
                foreach ($servers as $server) {
                    $marker = ResellerServerSuspension::query()->where('server_id', $server->id)->first();
                    if ($marker !== null && (int) $marker->reseller_id !== (int) $reseller->id) {
                        throw new \RuntimeException('A server suspension marker belongs to another reseller.');
                    }
                    // A pre-existing suspension has no marker and must survive unsuspension.
                    if ($server->isSuspended()) {
                        continue;
                    }

                    $marker?->delete();
                    $marker = ResellerServerSuspension::query()->create([
                        'reseller_id' => $reseller->id,
                        'server_id' => $server->id,
                    ]);
                    $changed[] = ['server' => $server, 'marker' => $marker];
                    try {
                        $this->suspension->toggle($server, TogglesServerSuspension::ACTION_SUSPEND);
                    } catch (Throwable $throwable) {
                        // If core reverted the state, this attempt did not suspend anything.
                        // Otherwise retain the marker so the compensating pass can restore it.
                        $server->refresh();
                        if (! $server->isSuspended()) {
                            $marker->delete();
                            array_pop($changed);
                        }
                        throw $throwable;
                    }
                    $marker->forceFill(['suspended_at' => now()])->saveOrFail();
                }

                return $reseller->refresh();
            } catch (Throwable $throwable) {
                $compensationFailed = false;
                foreach (array_reverse($changed) as $entry) {
                    try {
                        $marker = $entry['marker']->fresh();
                        if ($marker === null) {
                            continue;
                        }
                        $server = $entry['server']->refresh();
                        if ($server->isSuspended()) {
                            $this->suspension->toggle($server, TogglesServerSuspension::ACTION_UNSUSPEND);
                        }
                        $marker->delete();
                    } catch (Throwable $compensation) {
                        // Keep the reseller suspended and the marker so a later unsuspend()
                        // can finish restoring the server instead of losing track of it.
                        $compensationFailed = true;
                        report($compensation);
                    }
                }

                if (! $compensationFailed && $statusChanged) {
                    DB::transaction(function () use ($reseller, $original): void {
                        $reseller->forceFill($original)->saveOrFail();
                    });
                }

                throw $throwable;
            }
        });
    }

    public function unsuspend(Reseller $reseller): Reseller
    {
        return $this->pools->lock($reseller, function () use ($reseller): Reseller {
            $reseller = Reseller::query()->findOrFail($reseller->getKey());
            $markers = ResellerServerSuspension::query()
                ->where('reseller_id', $reseller->id)
                ->with('server')
                ->orderBy('id')
                ->get();

            foreach ($markers as $marker) {
                $server = $marker->server;
                if (! $server instanceof Server) {
                    $marker->delete();
                    continue;
                }
                if ($server->isSuspended()) {
                    // Only markers created by suspend() are restored here. Servers
                    // suspended for another reason have no marker and are untouched.
                    $this->suspension->toggle($server, TogglesServerSuspension::ACTION_UNSUSPEND);
                }
                $marker->delete();
            }

            DB::transaction(function () use ($reseller): void {
                $reseller->forceFill([
                    'status' => Reseller::STATUS_ACTIVE,
                    'suspended_at' => null,
                    'suspension_reason' => null,
                ])->saveOrFail();
            });

            return $reseller->refresh();
        });
    }
}
