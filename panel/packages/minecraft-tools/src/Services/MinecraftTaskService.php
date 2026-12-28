<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Services;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOneExtensions\MinecraftTools\Jobs\ReconcileMinecraftTask;
use AegisOneExtensions\MinecraftTools\Jobs\RunMinecraftTask;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Support\TaskActivity;

/** Creates and conditionally transitions server-scoped queued tasks. */
final class MinecraftTaskService
{
    public function start(
        Server $server,
        string $type,
        array $payload,
        ?User $actor = null,
        ?string $idempotencyKey = null,
        ?string $downloadUrl = null,
        ?int $expectedSize = null,
    ): MinecraftTask {
        if (! preg_match('/^[a-z][a-z0-9_]{2,63}$/D', $type)) {
            throw new \InvalidArgumentException('Invalid task type.');
        }
        if ($idempotencyKey !== null) {
            $idempotencyKey = substr($idempotencyKey, 0, 128);
            $existing = MinecraftTask::query()
                ->where('server_id', $server->id)
                ->where('type', $type)
                ->where('idempotency_key', $idempotencyKey)
                ->whereIn('status', MinecraftTask::ACTIVE)
                ->first();
            if ($existing instanceof MinecraftTask) {
                return $existing;
            }
        }

        try {
            $task = DB::transaction(function () use ($server, $type, $payload, $actor, $idempotencyKey, $downloadUrl, $expectedSize): MinecraftTask {
                Server::query()->whereKey($server->id)->lockForUpdate()->firstOrFail();
                if ($idempotencyKey !== null) {
                    // Terminal rows retain their history but release the key so
                    // a later, intentional repetition can create a new task.
                    MinecraftTask::query()
                        ->where('server_id', $server->id)
                        ->where('type', $type)
                        ->where('idempotency_key', $idempotencyKey)
                        ->whereNotIn('status', MinecraftTask::ACTIVE)
                        ->update(['idempotency_key' => null]);
                }

                return MinecraftTask::query()->create([
                    'uuid' => Str::uuid()->toString(),
                    'server_id' => $server->id,
                    'requested_by' => $actor?->id,
                    'type' => $type,
                    'idempotency_key' => $idempotencyKey,
                    'payload' => $payload,
                    'status' => MinecraftTask::QUEUED,
                    'progress' => 0,
                    'status_message' => 'Waiting for a queue worker.',
                    'download_url' => $downloadUrl,
                    'expected_size' => $expectedSize,
                ]);
            });
        } catch (Throwable $exception) {
            // A concurrent request with the same key may have won the unique index.
            if ($idempotencyKey !== null) {
                $existing = MinecraftTask::query()
                    ->where('server_id', $server->id)
                    ->where('type', $type)
                    ->where('idempotency_key', $idempotencyKey)
                    ->whereIn('status', MinecraftTask::ACTIVE)
                    ->first();
                if ($existing instanceof MinecraftTask) {
                    return $existing;
                }
            }
            throw $exception;
        }

        TaskActivity::log($task, 'queued', $actor, 'Queued '.$type.'.');
        try {
            dispatch(new RunMinecraftTask((int) $task->id))->afterCommit();
        } catch (Throwable $exception) {
            $this->fail($task, 'The operation could not be queued. Check the queue worker and try again.');
            throw new \RuntimeException('The operation could not be queued. Check the queue worker and try again.', 0, $exception);
        }

        return $task->fresh(['server', 'requestedBy']) ?? $task;
    }

    public function get(Server $server, int|string $id): MinecraftTask
    {
        $task = MinecraftTask::query()
            ->with(['server', 'requestedBy'])
            ->where('server_id', $server->id)
            ->where(function ($query) use ($id): void {
                if (ctype_digit((string) $id)) {
                    $query->where('id', (int) $id);
                } else {
                    $query->where('uuid', (string) $id);
                }
            })
            ->first();
        if (! $task instanceof MinecraftTask) {
            throw (new ModelNotFoundException())->setModel(MinecraftTask::class, [(string) $id]);
        }

        return $task;
    }

    /** @return list<MinecraftTask> */
    public function list(Server $server, ?string $type = null, int $limit = 50): array
    {
        return MinecraftTask::query()
            ->with(['server', 'requestedBy'])
            ->where('server_id', $server->id)
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->latest('id')
            ->limit(max(1, min($limit, 100)))
            ->get()
            ->all();
    }

    public function markRunning(MinecraftTask $task): bool
    {
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->where('status', MinecraftTask::QUEUED)
            ->update(['status' => MinecraftTask::RUNNING, 'error' => null]);
        if ($updated === 1) {
            $task->refresh();
            TaskActivity::log($task, 'started');
        }

        return $updated === 1;
    }

    public function progress(MinecraftTask $task, float $progress, ?string $message = null): void
    {
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->whereIn('status', MinecraftTask::ACTIVE)
            ->update([
                'progress' => max(0, min(100, $progress)),
                'status_message' => $message,
            ]);
        if ($updated === 1) {
            $task->refresh();
        }
    }

    public function attachDownload(MinecraftTask $task, string $url, int $size, array $metadata): bool
    {
        return DB::transaction(function () use ($task, $url, $size, $metadata): bool {
            $current = MinecraftTask::query()->whereKey($task->id)->lockForUpdate()->first();
            if (! $current instanceof MinecraftTask || ! in_array($current->status, MinecraftTask::ACTIVE, true)) {
                return false;
            }
            // Save through the model so the encrypted cast is applied. A direct
            // query-builder update would not reliably encrypt this column.
            $current->forceFill([
                'download_url' => $url,
                'expected_size' => $size,
                'payload' => array_replace($current->payload ?? [], $metadata),
            ])->save();
            $task->refresh();

            return true;
        });
    }

    public function attachWings(MinecraftTask $task, string $identifier, string $token): bool
    {
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->where('status', MinecraftTask::RUNNING)
            ->whereNull('wings_identifier')
            ->update([
                'wings_identifier' => $identifier,
                'queue_token' => $token,
                'status_message' => 'Downloading from the verified provider.',
            ]);
        if ($updated === 1) {
            $task->refresh();
        }

        return $updated === 1;
    }

    public function updatePayload(MinecraftTask $task, array $payload): bool
    {
        return DB::transaction(function () use ($task, $payload): bool {
            $current = MinecraftTask::query()->whereKey($task->id)->lockForUpdate()->first();
            if (! $current instanceof MinecraftTask || ! in_array($current->status, MinecraftTask::ACTIVE, true)) {
                return false;
            }
            $current->forceFill([
                'payload' => array_replace($current->payload ?? [], $payload),
            ])->save();
            $task->refresh();

            return true;
        });
    }

    public function complete(MinecraftTask $task, array $result = [], ?string $message = null): void
    {
        $hasWingsDownload = is_string($task->wings_identifier) && $task->wings_identifier !== '';
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->whereIn('status', MinecraftTask::ACTIVE)
            ->update([
                'status' => MinecraftTask::COMPLETED,
                'progress' => 100,
                'status_message' => $message ?? 'Completed.',
                'result' => json_encode($result, JSON_THROW_ON_ERROR),
                'error' => null,
                'idempotency_key' => null,
                // Keep the internal handle until Wings cancellation is confirmed.
                // It is never exposed by toApiArray().
                'wings_identifier' => $hasWingsDownload ? $task->wings_identifier : null,
                'queue_token' => $hasWingsDownload ? $task->queue_token : null,
                'download_url' => null,
                'completed_at' => now(),
            ]);
        if ($updated === 1) {
            $task->refresh();
            if (! $this->cleanupTerminalDownload($task)) {
                $this->scheduleTerminalCleanup($task);
            }
            TaskActivity::log($task, 'completed');
        }
    }

    public function fail(MinecraftTask $task, string $message): void
    {
        $hasWingsDownload = is_string($task->wings_identifier) && $task->wings_identifier !== '';
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->whereIn('status', MinecraftTask::ACTIVE)
            ->update([
                'status' => MinecraftTask::FAILED,
                'status_message' => 'Failed.',
                'error' => $this->safeErrorMessage($message),
                'idempotency_key' => null,
                'wings_identifier' => $hasWingsDownload ? $task->wings_identifier : null,
                'queue_token' => $hasWingsDownload ? $task->queue_token : null,
                'download_url' => null,
                'completed_at' => now(),
            ]);
        if ($updated === 1) {
            $task->refresh();
            if (! $this->cleanupTerminalDownload($task)) {
                $this->scheduleTerminalCleanup($task);
            }
            TaskActivity::log($task, 'failed', null, $this->safeErrorMessage($message));
        }
    }

    public function cancel(Server $server, int|string $id, ?User $actor = null): MinecraftTask
    {
        $task = $this->get($server, $id);
        if (! in_array($task->status, MinecraftTask::ACTIVE, true)) {
            // A previous cleanup may have been interrupted. Retry it without
            // changing the terminal status or exposing its internal identifier.
            if (in_array($task->status, [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED], true)
                && ! $this->cleanupTerminalDownload($task)) {
                $this->scheduleTerminalCleanup($task);
            }

            return $task->fresh(['server', 'requestedBy']) ?? $task;
        }
        $hasWingsDownload = is_string($task->wings_identifier) && $task->wings_identifier !== '';
        $updated = MinecraftTask::query()
            ->whereKey($task->id)
            ->whereIn('status', MinecraftTask::ACTIVE)
            ->update([
                'status' => MinecraftTask::CANCELLED,
                'status_message' => 'Cancellation requested.',
                'idempotency_key' => null,
                'wings_identifier' => $hasWingsDownload ? $task->wings_identifier : null,
                'queue_token' => $hasWingsDownload ? $task->queue_token : null,
                'download_url' => null,
                'completed_at' => now(),
            ]);
        if ($updated !== 1) {
            return $this->get($server, $id);
        }
        $task->refresh();
        if (! $this->cleanupTerminalDownload($task)) {
            $this->scheduleTerminalCleanup($task);
        }
        TaskActivity::log($task, 'cancelled', $actor);

        return $task->fresh(['server', 'requestedBy']) ?? $task;
    }

    /** Attempt to stop a retained Wings pull and clear its internal handles. */
    public function cleanupTerminalDownload(MinecraftTask $task): bool
    {
        if (! in_array($task->status, [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED], true)
            || ! $task->server instanceof Server) {
            return false;
        }
        $identifier = is_string($task->wings_identifier) ? $task->wings_identifier : '';
        if ($identifier !== '') {
            try {
                WingsDownloadClient::forServer($task->server)->cancel($identifier);
            } catch (DaemonConnectionException $exception) {
                if ($exception->getStatusCode() !== 404) {
                    return false;
                }
            } catch (Throwable) {
                return false;
            }
        }

        $query = MinecraftTask::query()
            ->whereKey($task->id)
            ->whereIn('status', [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED]);
        if ($identifier === '') {
            $query->whereNull('wings_identifier');
        } else {
            $query->where('wings_identifier', $identifier);
        }
        $updated = $query->update([
            'wings_identifier' => null,
            'queue_token' => null,
            'download_url' => null,
        ]);
        if ($updated === 1) {
            $task->refresh();

            return true;
        }

        // Another worker may have completed the same cleanup. Only report
        // success after refreshing and confirming that no internal handle remains.
        try {
            $task->refresh();
        } catch (Throwable) {
            return false;
        }

        return in_array($task->status, [MinecraftTask::COMPLETED, MinecraftTask::CANCELLED, MinecraftTask::FAILED], true)
            && ($task->wings_identifier === null || $task->wings_identifier === '')
            && $task->queue_token === null
            && $task->download_url === null;
    }

    private function scheduleTerminalCleanup(MinecraftTask $task): void
    {
        try {
            dispatch(new ReconcileMinecraftTask((int) $task->id, (string) ($task->queue_token ?? '')))
                ->delay(now()->addSeconds(5))
                ->afterCommit();
        } catch (Throwable $exception) {
            // The internal identifier remains stored for a later explicit retry.
            report($exception);
        }
    }

    private function safeErrorMessage(string $message): string
    {
        $message = preg_replace('#https?://[^\\s]+#i', '[redacted URL]', $message) ?? $message;

        return mb_substr($message, 0, 4000);
    }
}
