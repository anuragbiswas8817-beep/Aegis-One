<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Throwable;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Services\MinecraftTaskService;
use AegisOneExtensions\MinecraftTools\Services\TaskExecutor;

/** Executes one extension task in the standard queue. */
final class RunMinecraftTask implements ShouldQueue
{
    use Dispatchable;
    use Queueable;
    use SerializesModels;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public readonly int $taskId)
    {
        $this->queue = 'standard';
    }

    public function handle(MinecraftTaskService $tasks, TaskExecutor $executor): void
    {
        $task = MinecraftTask::query()->with(['server', 'requestedBy'])->find($this->taskId);
        if (! $task instanceof MinecraftTask || ! in_array($task->status, MinecraftTask::ACTIVE, true)) {
            return;
        }
        if (! $tasks->markRunning($task)) {
            return;
        }

        try {
            $executor->execute($task);
        } catch (Throwable $exception) {
            $message = $exception->getMessage() !== ''
                ? $exception->getMessage()
                : 'The queued operation failed. Inspect the server activity and try again.';
            $tasks->fail($task, $message);
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        $task = MinecraftTask::query()->find($this->taskId);
        if ($task instanceof MinecraftTask) {
            app(MinecraftTaskService::class)->fail(
                $task,
                'The queue stopped this operation. Check the worker and server files before retrying.',
            );
        }
    }
}
