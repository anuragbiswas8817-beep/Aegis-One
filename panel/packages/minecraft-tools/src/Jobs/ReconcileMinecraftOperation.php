<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Throwable;
use AegisOneExtensions\MinecraftTools\Services\MinecraftOperationService;

/** Short queued poll that updates progress and reconciles a finished Wings pull. */
final class ReconcileMinecraftOperation implements ShouldQueue
{
    use Dispatchable;
    use Queueable;
    use SerializesModels;

    public int $timeout = 30;
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 30, 60];

    public function __construct(
        public readonly int $operationId,
        public readonly string $token,
    ) {
        $this->queue = 'standard';
    }

    public function handle(MinecraftOperationService $service): void
    {
        $service->reconcileQueued($this->operationId, $this->token);
    }

    public function failed(?Throwable $exception = null): void
    {
        $service = app(MinecraftOperationService::class);
        $operation = \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation::query()->find($this->operationId);
        if (! $operation instanceof \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation) {
            return;
        }
        if (in_array($operation->status, [
            \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation::COMPLETED,
            \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation::CANCELLED,
            \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation::FAILED,
        ], true)) {
            // Do not re-fail a terminal row. Make one final cleanup attempt and
            // retain the handle for an explicit retry if Wings is unavailable.
            if (! $service->cleanupTerminalOperation($operation) && $exception !== null) {
                report($exception);
            }

            return;
        }
        if (in_array($operation->status, \AegisOneExtensions\MinecraftTools\Models\MinecraftOperation::ACTIVE, true)) {
            $service->failQueued(
                $this->operationId,
                'The queue could not continue this download. Any partial file remains in staging.',
            );
        }
    }
}
