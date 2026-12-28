<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Throwable;
use AegisOneExtensions\MinecraftTools\Models\MinecraftOperation;
use AegisOneExtensions\MinecraftTools\Services\MinecraftOperationService;

/** Starts one queued artifact pull without occupying a worker for the download. */
final class StartMinecraftOperation implements ShouldQueue
{
    use Dispatchable;
    use Queueable;
    use SerializesModels;

    public int $timeout = 30;
    public int $tries = 1;

    public function __construct(public readonly int $operationId)
    {
        $this->queue = 'standard';
    }

    public function handle(MinecraftOperationService $service): void
    {
        $operation = MinecraftOperation::query()->find($this->operationId);
        if (! $operation instanceof MinecraftOperation || $operation->status !== MinecraftOperation::PENDING) {
            return;
        }

        if (! $service->startQueued($operation)) {
            // Another artifact is using the panel's two Wings slots. Complete
            // this attempt and queue a delayed successor instead of consuming
            // the only allowed attempt with a release.
            self::dispatch($this->operationId)
                ->delay(now()->addSeconds(30))
                ->afterCommit();
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        app(MinecraftOperationService::class)->failQueued(
            $this->operationId,
            'The queue could not start this download. Check the staging directory before retrying.',
        );
    }
}
