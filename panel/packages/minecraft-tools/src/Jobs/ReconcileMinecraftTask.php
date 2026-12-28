<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Services\MinecraftTaskService;
use AegisOneExtensions\MinecraftTools\Services\TaskExecutor;

/** Polls a Wings identifier without holding a worker during the transfer. */
final class ReconcileMinecraftTask implements ShouldQueue
{
    use Dispatchable;
    use Queueable;
    use SerializesModels;

    public int $timeout = 30;
    public int $tries = 3;
    public array $backoff = [15, 30, 60];

    public function __construct(public readonly int $taskId, public readonly string $token)
    {
        $this->queue = 'standard';
    }

    public function handle(MinecraftTaskService $tasks, TaskExecutor $executor): void
    {
        $task = MinecraftTask::query()->with(['server', 'requestedBy'])->find($this->taskId);
        if (! $task instanceof MinecraftTask) {
            return;
        }
        if (in_array($task->status, [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED], true)) {
            if (! $tasks->cleanupTerminalDownload($task)) {
                throw new \RuntimeException('Wings cleanup is still pending; the internal download handle was retained.');
            }

            return;
        }
        if ($task->status !== MinecraftTask::RUNNING
            || $task->queue_token !== $this->token
            || ! is_string($task->wings_identifier)
            || $task->wings_identifier === ''
        ) {
            return;
        }

        try {
            $executor->reconcile($task);
        } catch (Throwable $exception) {
            $tasks->fail($task, $exception->getMessage() !== ''
                ? $exception->getMessage()
                : 'The queued operation could not be reconciled; inspect the server files before retrying.');

            return;
        }
        $task->refresh();
        if ($task->status !== MinecraftTask::RUNNING || ! is_string($task->wings_identifier) || $task->wings_identifier === '') {
            return;
        }

        $next = Str::uuid()->toString();
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->where('status', MinecraftTask::RUNNING)
            ->where('queue_token', $this->token)
            ->update(['queue_token' => $next]);
        if ($updated === 1) {
            self::dispatch($task->id, $next)->delay(now()->addSeconds(10))->afterCommit();
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        $task = MinecraftTask::query()->find($this->taskId);
        if (! $task instanceof MinecraftTask) {
            return;
        }
        $tasks = app(MinecraftTaskService::class);
        if (in_array($task->status, [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED], true)) {
            // Do not re-fail a terminal row. Make one final cleanup attempt;
            // if Wings is still unavailable, its retained handle can be retried
            // explicitly without repeatedly changing the terminal state.
            if (! $tasks->cleanupTerminalDownload($task) && $exception !== null) {
                report($exception);
            }

            return;
        }
        $tasks->fail($task, 'The queue could not continue this operation. Check the server files before retrying.');
    }
}
