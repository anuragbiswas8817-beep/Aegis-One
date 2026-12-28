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
use AegisOneExtensions\MinecraftTools\Jobs\ReconcileMinecraftOperation;
use AegisOneExtensions\MinecraftTools\Jobs\StartMinecraftOperation;
use AegisOneExtensions\MinecraftTools\Models\MinecraftOperation;
use AegisOneExtensions\MinecraftTools\Provider\DownloadPlan;
use AegisOneExtensions\MinecraftTools\Provider\ProviderManager;
use AegisOneExtensions\MinecraftTools\Support\OperationActivity;
use AegisOneExtensions\MinecraftTools\Support\ServerContextDetector;
use AegisOneExtensions\MinecraftTools\Support\UrlPolicy;

/** Creates, queues, reconciles, and cancels staged artifact downloads for one server. */
final class MinecraftOperationService
{
    private const string STAGING_ROOT = '/minecraft-tools/incoming';
    private const array DIRECTORIES = ['/plugins', '/mods'];
    private const int MAX_SLOTS = 2;
    private const int RECONCILE_DELAY = 10;
    private const int RECONCILE_RETRY_DELAY = 15;

    public function __construct(
        private readonly ProviderManager $providers,
        private readonly ServerContextDetector $detector,
    ) {}

    public function start(
        Server $server,
        string $providerId,
        string $project,
        string $version,
        ?string $file,
        ?string $platform,
        string $directory,
        ?User $actor = null,
    ): MinecraftOperation {
        $directory = $this->directory($directory);
        $context = $this->detector->detect($server);
        if (! $context['detected'] || $context['edition'] !== 'java' || $context['software'] === 'unknown') {
            throw new OperationException('A recognized Java Minecraft context is required before downloading an artifact.', 422);
        }
        $this->assertProviderSupportsContext($context, $providerId);
        $plan = $this->providers->get($providerId)->download($project, $version, $file, $platform);
        $this->assertCompatible($context, $plan, $providerId, $platform);
        $fileName = $this->fileName($plan->file->name);
        $size = $plan->file->size;
        if ($size === null || $size < 1) {
            throw new OperationException('The provider did not supply a positive file size; refusing an unverifiable download.', 422);
        }
        UrlPolicy::assertHttps($plan->url);
        $hash = $plan->file->preferredHash();
        $uuid = Str::uuid()->toString();
        $stagingPath = self::STAGING_ROOT.'/'.$uuid;
        $compatibility = $this->compatibility($context, $plan);

        $operation = DB::transaction(function () use ($server, $actor, $providerId, $plan, $fileName, $directory, $stagingPath, $size, $hash, $uuid, $compatibility): MinecraftOperation {
            // Serialize operation creation on the server row. The worker separately
            // reserves Wings slots so queued jobs cannot exceed the panel limit.
            Server::query()->whereKey($server->id)->lockForUpdate()->firstOrFail();

            return MinecraftOperation::query()->create([
                'uuid' => $uuid,
                'server_id' => $server->id,
                'requested_by' => $actor?->id,
                'kind' => 'artifact_download',
                'provider' => $providerId,
                'project_id' => $plan->version->project->id,
                'project_slug' => $plan->version->project->slug,
                'project_name' => $plan->version->project->name,
                'version_id' => $plan->version->id,
                'version_name' => $plan->version->name,
                'file_name' => $fileName,
                'directory' => $directory,
                'staging_path' => $stagingPath,
                'download_url' => $plan->url,
                'status' => MinecraftOperation::PENDING,
                'progress' => 0,
                'expected_size' => $size,
                'hash_algorithm' => $hash['algorithm'] ?? null,
                'expected_hash' => $hash['value'] ?? null,
                'compatibility' => $compatibility,
            ]);
        });

        OperationActivity::log($operation, 'queued', $actor);

        try {
            dispatch(new StartMinecraftOperation((int) $operation->id))->afterCommit();
        } catch (Throwable $exception) {
            $this->failOperation($operation, 'The download could not be queued. Check the queue worker and try again.', $actor, $exception);

            throw new OperationException('The download could not be queued. Check the queue worker and try again.', 502);
        }

        return $operation->fresh() ?? $operation;
    }

    /**
     * Reserve a slot and start one pending operation. False means that another
     * operation currently owns both panel slots and the job should queue a retry.
     */
    public function startQueued(MinecraftOperation $operation): bool
    {
        $operation = $operation->fresh(['server', 'requestedBy']);
        if (! $operation instanceof MinecraftOperation || $operation->status !== MinecraftOperation::PENDING) {
            return true;
        }
        if (! $this->reserveSlot($operation)) {
            return false;
        }

        $operation = $operation->fresh(['server', 'requestedBy']);
        if (! $operation instanceof MinecraftOperation || $operation->status !== MinecraftOperation::STARTING) {
            return true;
        }

        $wings = null;
        $identifier = null;

        try {
            if (! is_string($operation->download_url) || $operation->download_url === '') {
                throw new OperationException('The queued download has no verified source URL.', 422);
            }
            // Recheck the destination at execution time as well as at submission.
            UrlPolicy::assertHttps($operation->download_url, resolveHost: true);
            $wings = WingsDownloadClient::forServer($operation->server);
            $this->ensureDirectory($wings, $operation->directory);
            $this->ensureDirectory($wings, $operation->staging_path);
            $this->assertDestinationAvailable($wings, $operation->directory, $operation->file_name);
            $identifier = $wings->pull($operation->download_url, $operation->staging_path, $operation->file_name);

            $operation = $operation->fresh(['server', 'requestedBy']);
            if (! $operation instanceof MinecraftOperation
                || in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)) {
                if ($operation instanceof MinecraftOperation) {
                    $this->handleUnconfirmedPull($operation, $wings, $identifier);
                } else {
                    $this->cancelPullAndReport($wings, $identifier);
                }

                return true;
            }

            $token = Str::uuid()->toString();
            $updated = MinecraftOperation::query()
                ->whereKey($operation->id)
                ->where('status', MinecraftOperation::STARTING)
                ->update([
                    'wings_identifier' => $identifier,
                    'status' => MinecraftOperation::RUNNING,
                    'queue_token' => $token,
                    'progress' => 0,
                    'error' => null,
                ]);
            if ($updated !== 1) {
                $this->handleUnconfirmedPull($operation, $wings, $identifier);

                return true;
            }

            $operation->refresh();
            OperationActivity::log($operation, 'started');
            $this->dispatchReconcile((int) $operation->id, $token, self::RECONCILE_DELAY);

            return true;
        } catch (Throwable $exception) {
            if ($this->isWingsCapacityException($exception)) {
                $updated = MinecraftOperation::query()
                    ->whereKey($operation->id)
                    ->where('status', MinecraftOperation::STARTING)
                    ->update([
                        'status' => MinecraftOperation::PENDING,
                        'queue_token' => null,
                        'error' => null,
                    ]);
                if ($updated === 1) {
                    $operation->refresh();
                    OperationActivity::log($operation, 'queued', null, 'Waiting for a Wings download slot.');
                }

                return false;
            }
            if ($identifier !== null && $wings !== null) {
                try {
                    $wings->cancel($identifier);
                } catch (Throwable) {
                    // The operation error below tells the administrator to inspect staging.
                }
            }
            $message = $exception instanceof OperationException
                ? $exception->getMessage()
                : 'Wings could not start the download. Check the staged files and try again.';
            $this->failOperation($operation, $message, null, $exception);

            return true;
        }
    }

    /** Reconcile a pull whose STARTING-to-RUNNING transition was lost. */
    private function handleUnconfirmedPull(
        MinecraftOperation $operation,
        WingsDownloadClient $wings,
        string $identifier,
    ): void {
        $operation->refresh();
        $terminalStatuses = [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED];
        if (in_array($operation->status, $terminalStatuses, true)) {
            // Do not overwrite a different handle owned by another worker. If
            // this row has no handle, retain ours for terminal cleanup.
            if ($operation->wings_identifier === null || $operation->wings_identifier === '') {
                MinecraftOperation::query()
                    ->whereKey($operation->id)
                    ->whereIn('status', $terminalStatuses)
                    ->whereNull('wings_identifier')
                    ->update([
                        'wings_identifier' => $identifier,
                        'queue_token' => null,
                        'download_url' => null,
                    ]);
                $operation->refresh();
            }
            if ($operation->wings_identifier === null || $operation->wings_identifier === ''
                || (string) $operation->wings_identifier !== $identifier) {
                $this->cancelPullAndReport($wings, $identifier);
            }
            if (! $this->cleanupTerminalOperation($operation)) {
                $this->scheduleTerminalCleanup($operation);
            }

            return;
        }

        if ($operation->status === MinecraftOperation::STARTING) {
            if ($operation->wings_identifier === null || $operation->wings_identifier === '') {
                MinecraftOperation::query()
                    ->whereKey($operation->id)
                    ->where('status', MinecraftOperation::STARTING)
                    ->whereNull('wings_identifier')
                    ->update(['wings_identifier' => $identifier]);
                $operation->refresh();
            }
            if ($operation->wings_identifier === $identifier) {
                // This worker still owns the STARTING row. Fail it with the
                // identifier attached so cleanup can stop this exact pull.
                $this->failOperation($operation, 'Wings could not start the download. Check the staged files and try again.');

                return;
            }
        }

        // PENDING/RUNNING (or a different STARTING owner) belongs to another
        // worker. Cancel only the pull created by this attempt.
        $this->cancelPullAndReport($wings, $identifier);
    }

    private function cancelPullAndReport(WingsDownloadClient $wings, string $identifier): void
    {
        try {
            $wings->cancel($identifier);
        } catch (Throwable $exception) {
            // There is no safe row to attach an unowned identifier to. Keep the
            // failure visible rather than silently losing the handle.
            report($exception);
        }
    }

    /** @return list<MinecraftOperation> */
    public function list(Server $server): array
    {
        return MinecraftOperation::query()
            ->where('server_id', $server->id)
            ->latest('id')
            ->limit(50)
            ->get()
            ->all();
    }

    public function get(Server $server, int|string $id): MinecraftOperation
    {
        return $this->find($server, $id);
    }

    /** Run one short queue poll. The token invalidates duplicate or stale jobs. */
    public function reconcileQueued(int $operationId, string $token): void
    {
        $operation = MinecraftOperation::query()->with(['server', 'requestedBy'])->find($operationId);
        if (! $operation instanceof MinecraftOperation) {
            return;
        }
        if (in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)) {
            if (! $this->cleanupTerminalOperation($operation)) {
                throw new \RuntimeException('Wings cleanup is still pending; the internal download handle was retained.');
            }

            return;
        }
        if ($operation->status !== MinecraftOperation::RUNNING || $operation->queue_token !== $token) {
            return;
        }

        $wings = WingsDownloadClient::forServer($operation->server);

        try {
            $active = $wings->activeDownloads();
            $operation = $operation->fresh(['server', 'requestedBy']);
            if (! $operation instanceof MinecraftOperation
                || $operation->status !== MinecraftOperation::RUNNING
                || $operation->queue_token !== $token
            ) {
                return;
            }

            $identifier = (string) $operation->wings_identifier;
            if (isset($active[$identifier])) {
                $nextToken = Str::uuid()->toString();
                $updated = MinecraftOperation::query()
                    ->whereKey($operation->id)
                    ->where('status', MinecraftOperation::RUNNING)
                    ->where('queue_token', $token)
                    ->update([
                        'progress' => $active[$identifier]['progress'] * 100,
                        'queue_token' => $nextToken,
                    ]);
                if ($updated === 1) {
                    $this->dispatchReconcile($operationId, $nextToken, self::RECONCILE_RETRY_DELAY);
                }

                return;
            }

            $previousStatus = $operation->status;
            $this->reconcileFinished($wings, $operation);
            $operation->refresh();
            if ($operation->status !== $previousStatus) {
                // complete()/fail() have already persisted and attempted terminal
                // handle cleanup. Do not overwrite that state with a stale save.
                $this->logTerminal($operation);

                return;
            }

            $this->scheduleReconcile($operation, $token, self::RECONCILE_RETRY_DELAY);
        } catch (DaemonConnectionException $exception) {
            if ($exception->getStatusCode() === 404) {
                $this->failOperation($operation, 'Wings could not verify the download because the server endpoint was not found.');

                return;
            }
            // A transient Wings failure must not turn an unknown download into a
            // misleading terminal state. Queue another short poll instead.
            $this->scheduleReconcile($operation, $token, 30);
        } catch (Throwable $exception) {
            $this->failQueued($operationId, 'The download result could not be verified. Check the staging directory before retrying.', $exception);
        }
    }

    /** Mark a queued operation failed and best-effort cancel any known Wings pull. */
    public function failQueued(int $operationId, string $message, ?Throwable $exception = null): void
    {
        $operation = MinecraftOperation::query()->with(['server', 'requestedBy'])->find($operationId);
        if (! $operation instanceof MinecraftOperation || ! in_array($operation->status, MinecraftOperation::ACTIVE, true)) {
            return;
        }

        if (is_string($operation->wings_identifier) && $operation->wings_identifier !== '') {
            try {
                WingsDownloadClient::forServer($operation->server)->cancel($operation->wings_identifier);
            } catch (Throwable) {
                // The operation remains failed; its staging path is retained for review.
            }
        }

        $this->failOperation($operation, $message, null, $exception);
    }

    public function cancel(Server $server, int|string $id, ?User $actor = null): MinecraftOperation
    {
        $operation = $this->find($server, $id);
        if (! in_array($operation->status, MinecraftOperation::ACTIVE, true)) {
            if (in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)) {
                if (! $this->cleanupTerminalOperation($operation)) {
                    $this->scheduleTerminalCleanup($operation);
                }
                if ($operation->status === MinecraftOperation::COMPLETED) {
                    throw new OperationException('This download is already finished.', 409);
                }

                return $operation->fresh() ?? $operation;
            }
            throw new OperationException('This download is already finished.', 409);
        }

        if (in_array($operation->status, [MinecraftOperation::PENDING, MinecraftOperation::STARTING], true)) {
            $hasWingsDownload = is_string($operation->wings_identifier) && $operation->wings_identifier !== '';
            $updated = MinecraftOperation::query()
                ->whereKey($operation->id)
                ->whereIn('status', [MinecraftOperation::PENDING, MinecraftOperation::STARTING])
                ->update([
                    'status' => MinecraftOperation::CANCELLED,
                    'queue_token' => $hasWingsDownload ? $operation->queue_token : null,
                    'wings_identifier' => $hasWingsDownload ? $operation->wings_identifier : null,
                    'download_url' => null,
                    'error' => 'Download cancelled before it started. Any partial file remains in the staging directory.',
                    'completed_at' => null,
                ]);
            if ($updated === 1) {
                $operation->refresh();
                if (! $this->cleanupTerminalOperation($operation)) {
                    $this->scheduleTerminalCleanup($operation);
                }
                OperationActivity::log($operation, 'cancelled', $actor);

                return $operation;
            }

            // It may have started while this request was in flight. Re-read and
            // use the running cancellation path instead of overwriting its state.
            $operation->refresh();
            if ($operation->status !== MinecraftOperation::RUNNING) {
                throw new OperationException('This download has already finished; refresh to see its result.', 409);
            }
        }

        $wings = WingsDownloadClient::forServer($server);
        $active = $wings->activeDownloads();
        $identifier = $operation->wings_identifier;
        if (! is_string($identifier) || $identifier === '' || ! isset($active[$identifier])) {
            $this->reconcileFinished($wings, $operation);
            $operation->refresh();
            $this->logTerminal($operation);

            throw new OperationException('This download has already finished; refresh to see its result.', 409);
        }
        $updated = MinecraftOperation::query()
            ->whereKey($operation->id)
            ->where('status', MinecraftOperation::RUNNING)
            ->update([
                'status' => MinecraftOperation::CANCELLED,
                'queue_token' => $operation->queue_token,
                'wings_identifier' => $identifier,
                'download_url' => null,
                'progress' => $active[$identifier]['progress'] * 100,
                'error' => 'Download cancelled. Any partial file remains in the staging directory.',
                'completed_at' => null,
            ]);
        if ($updated !== 1) {
            $operation->refresh();
            if ($operation->status === MinecraftOperation::CANCELLED) {
                if (! $this->cleanupTerminalOperation($operation)) {
                    $this->scheduleTerminalCleanup($operation);
                }

                return $operation;
            }

            throw new OperationException('This download has already finished; refresh to see its result.', 409);
        }
        $operation->refresh();
        if (! $this->cleanupTerminalOperation($operation)) {
            $this->scheduleTerminalCleanup($operation);
        }
        OperationActivity::log($operation, 'cancelled', $actor);

        return $operation;
    }

    /** Stop a retained artifact pull and clear its internal handles. */
    public function cleanupTerminalOperation(MinecraftOperation $operation): bool
    {
        if (! in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)
            || ! $operation->server instanceof Server) {
            return false;
        }
        $identifier = is_string($operation->wings_identifier) ? $operation->wings_identifier : '';
        if ($identifier !== '') {
            try {
                WingsDownloadClient::forServer($operation->server)->cancel($identifier);
            } catch (DaemonConnectionException $exception) {
                if ($exception->getStatusCode() !== 404) {
                    return false;
                }
            } catch (Throwable) {
                return false;
            }
        }

        $query = MinecraftOperation::query()
            ->whereKey($operation->id)
            ->whereIn('status', [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED]);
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
            $operation->refresh();

            return true;
        }

        // A concurrent cleanup may have cleared the row already. Confirm the
        // refreshed state instead of returning success for a zero-row update.
        try {
            $operation->refresh();
        } catch (Throwable) {
            return false;
        }

        return in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)
            && ($operation->wings_identifier === null || $operation->wings_identifier === '')
            && $operation->queue_token === null
            && $operation->download_url === null;
    }

    private function scheduleTerminalCleanup(MinecraftOperation $operation): void
    {
        try {
            dispatch(new ReconcileMinecraftOperation((int) $operation->id, (string) ($operation->queue_token ?? '')))
                ->delay(now()->addSeconds(5))
                ->afterCommit();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function isWingsCapacityException(Throwable $exception): bool
    {
        if (! $exception instanceof DaemonConnectionException || $exception->getStatusCode() !== 400) {
            return false;
        }
        $message = mb_strtolower($exception->getMessage());

        return str_contains($message, 'limit') && str_contains($message, 'simultaneous remote file downloads');
    }

    private function reserveSlot(MinecraftOperation $operation): bool
    {
        return DB::transaction(function () use ($operation): bool {
            Server::query()->whereKey($operation->server_id)->lockForUpdate()->firstOrFail();
            $current = MinecraftOperation::query()->whereKey($operation->id)->lockForUpdate()->first();
            if (! $current instanceof MinecraftOperation || $current->status !== MinecraftOperation::PENDING) {
                // Another worker owns this operation (or it was cancelled).
                // Do not let this worker start a second pull.
                return false;
            }
            $slots = MinecraftOperation::query()
                ->where('server_id', $operation->server_id)
                ->whereIn('status', MinecraftOperation::SLOT_STATUSES)
                ->count();
            if ($slots >= self::MAX_SLOTS) {
                return false;
            }
            $current->forceFill([
                'status' => MinecraftOperation::STARTING,
                'error' => null,
            ])->save();
            OperationActivity::log($current, 'starting');

            return true;
        });
    }

    private function dispatchReconcile(int $operationId, string $token, int $delay): void
    {
        dispatch(new ReconcileMinecraftOperation($operationId, $token))
            ->delay(now()->addSeconds($delay))
            ->afterCommit();
    }

    private function scheduleReconcile(MinecraftOperation $operation, string $currentToken, int $delay): void
    {
        $nextToken = Str::uuid()->toString();
        $updated = MinecraftOperation::query()
            ->whereKey($operation->id)
            ->where('status', MinecraftOperation::RUNNING)
            ->where('queue_token', $currentToken)
            ->update(['queue_token' => $nextToken]);
        if ($updated === 1) {
            $this->dispatchReconcile((int) $operation->id, $nextToken, $delay);
        }
    }

    private function find(Server $server, int|string $id): MinecraftOperation
    {
        $operation = MinecraftOperation::query()
            ->where('server_id', $server->id)
            ->whereKey($id)
            ->first();
        if (! $operation instanceof MinecraftOperation) {
            throw new ModelNotFoundException('Minecraft operation not found.');
        }

        return $operation;
    }

    private function reconcileFinished(WingsDownloadClient $wings, MinecraftOperation $operation): void
    {
        try {
            $stagingFiles = $wings->directory($operation->staging_path);
            $staged = $this->findEntry($stagingFiles, $operation->file_name);
            $destinationFiles = $wings->directory($operation->directory);
            $destination = $this->findEntry($destinationFiles, $operation->file_name);

            // A previous reconciliation may have completed the move just before this
            // poll. The staging directory is intentionally retained, so its file is gone.
            if ($staged === null && $destination !== null) {
                if ($this->sizeMatches($destination, $operation->expected_size)) {
                    $this->complete($operation);
                } else {
                    $this->fail($operation, 'The destination file size does not match the provider metadata.');
                }

                return;
            }
            if ($staged === null) {
                $this->fail($operation, 'Wings ended the download without creating a staged file.');

                return;
            }
            if (! $this->sizeMatches($staged, $operation->expected_size)) {
                $this->fail($operation, 'The staged file size does not match the provider metadata; it may be partial. The file was retained for review.');

                return;
            }
            if ($destination !== null) {
                $this->fail($operation, 'The destination file appeared during download. The verified staged file was retained; no overwrite was performed.');

                return;
            }

            $wings->moveIntoDestination($operation->staging_path, $operation->directory, $operation->file_name);
            $afterMove = $this->findEntry($wings->directory($operation->directory), $operation->file_name);
            if ($afterMove !== null && $this->sizeMatches($afterMove, $operation->expected_size)) {
                $this->complete($operation);
            } else {
                $this->fail($operation, 'The move could not be verified. The staged file was retained for review.');
            }
        } catch (DaemonConnectionException $exception) {
            if ($exception->getStatusCode() === 404) {
                $this->fail($operation, 'The staging directory is missing; the download result could not be verified.');

                return;
            }
            // A transient Wings failure must not turn an unknown download into a
            // misleading terminal state. The next queue poll can retry reconciliation.
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $this->fail($operation, 'The download result could not be verified. Check the staging directory before retrying.');
        }
    }

    /** @param list<array<string, mixed>> $entries @return array<string, mixed>|null */
    private function findEntry(array $entries, string $name): ?array
    {
        foreach ($entries as $entry) {
            if (($entry['name'] ?? null) === $name) {
                return $entry;
            }
        }

        return null;
    }

    private function sizeMatches(?array $entry, ?int $expected): bool
    {
        return $entry !== null
            && ($entry['file'] ?? false) === true
            && ($entry['symlink'] ?? false) !== true
            && $expected !== null
            && (int) ($entry['size'] ?? -1) === $expected;
    }

    private function ensureDirectory(WingsDownloadClient $wings, string $directory): void
    {
        $wings->ensureDirectory($directory);
    }

    private function assertDestinationAvailable(WingsDownloadClient $wings, string $directory, string $fileName): void
    {
        if ($this->findEntry($wings->directory($directory), $fileName) !== null) {
            throw new OperationException('A file or directory with that name already exists in the destination. No overwrite was performed.', 409);
        }
    }

    private function complete(MinecraftOperation $operation): void
    {
        $this->transitionTerminalOperation($operation, [
            'status' => MinecraftOperation::COMPLETED,
            'progress' => 100,
            'error' => null,
            'completed_at' => now(),
        ]);
    }

    private function fail(MinecraftOperation $operation, string $message): void
    {
        $this->transitionTerminalOperation($operation, [
            'status' => MinecraftOperation::FAILED,
            'error' => $message,
            'completed_at' => null,
        ]);
    }

    private function failOperation(
        MinecraftOperation $operation,
        string $message,
        ?User $actor = null,
        ?Throwable $exception = null,
    ): void {
        $operation->refresh();
        if (! in_array($operation->status, MinecraftOperation::ACTIVE, true)) {
            return;
        }
        $transitioned = $this->transitionTerminalOperation($operation, [
            'status' => MinecraftOperation::FAILED,
            'error' => $message,
            'completed_at' => null,
        ]);
        if (! $transitioned) {
            return;
        }
        OperationActivity::log($operation, 'failed', $actor, $message);
        if ($exception !== null) {
            report($exception);
        }
    }

    /** @param array<string, mixed> $attributes */
    private function transitionTerminalOperation(MinecraftOperation $operation, array $attributes): bool
    {
        $operation->refresh();
        $hasWingsDownload = is_string($operation->wings_identifier) && $operation->wings_identifier !== '';
        $updated = MinecraftOperation::query()
            ->whereKey($operation->id)
            ->whereIn('status', MinecraftOperation::ACTIVE)
            ->update(array_merge($attributes, [
                // The encrypted URL is cleared, while the identifier and token
                // remain available only for internal cleanup retries.
                'queue_token' => $hasWingsDownload ? $operation->queue_token : null,
                'wings_identifier' => $hasWingsDownload ? $operation->wings_identifier : null,
                'download_url' => null,
            ]));
        $operation->refresh();
        if ($updated !== 1) {
            if (in_array($operation->status, [MinecraftOperation::COMPLETED, MinecraftOperation::CANCELLED, MinecraftOperation::FAILED], true)
                && ! $this->cleanupTerminalOperation($operation)) {
                $this->scheduleTerminalCleanup($operation);
            }

            return false;
        }
        if (! $this->cleanupTerminalOperation($operation)) {
            $this->scheduleTerminalCleanup($operation);
        }

        return true;
    }

    private function logTerminal(MinecraftOperation $operation): void
    {
        if ($operation->status === MinecraftOperation::COMPLETED) {
            OperationActivity::log($operation, 'completed');

            return;
        }
        if ($operation->status === MinecraftOperation::FAILED) {
            OperationActivity::log($operation, 'failed', null, $operation->error);
        }
    }

    private function directory(string $directory): string
    {
        $directory = trim($directory);
        if (! in_array($directory, self::DIRECTORIES, true)) {
            throw new OperationException('Choose either /plugins or /mods as the artifact destination.', 422);
        }

        return $directory;
    }

    private function fileName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || $name !== basename($name) || str_contains($name, '\\')
            || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,254}$/D', $name) !== 1) {
            throw new OperationException('The provider supplied an unsafe artifact filename.', 422);
        }

        return $name;
    }

    /** @param array<string, mixed> $context */
    private function assertProviderSupportsContext(array $context, string $providerId): void
    {
        $providerLoaders = [
            'curseforge' => ['forge', 'fabric', 'quilt', 'neoforge'],
            'hangar' => ['paper', 'waterfall', 'velocity'],
            'spiget' => ['paper', 'spigot', 'bukkit'],
        ];
        if (! isset($providerLoaders[$providerId])) {
            return;
        }

        $loader = $context['loader'];
        $providerLoader = $loader === 'bungee' ? 'waterfall' : $loader;
        if (! is_string($providerLoader) || ! in_array($providerLoader, $providerLoaders[$providerId], true)) {
            throw new OperationException('The selected provider does not support the detected server loader. Choose a compatible provider.', 422);
        }
    }

    /** @param array<string, mixed> $context */
    private function assertCompatible(array $context, DownloadPlan $plan, string $providerId, ?string $platform): void
    {
        $loader = $context['loader'];
        $version = $plan->version;
        $minecraft = $context['minecraft_version'];
        if (is_string($minecraft) && $version->gameVersions !== [] && ! in_array($minecraft, $version->gameVersions, true)) {
            throw new OperationException('This version does not list the server’s detected Minecraft version.', 422);
        }
        if ($context['software'] === 'vanilla' && $version->loaders !== []) {
            throw new OperationException('This artifact requires a mod loader, but the detected server is vanilla.', 422);
        }
        if (is_string($loader) && $version->loaders !== []) {
            $loaders = $version->loaders;
            if ($loader === 'bungee' || $loader === 'waterfall') {
                $loaders = array_map(fn (string $item): string => $item === 'bungee' ? 'waterfall' : $item, $loaders);
                $loader = 'waterfall';
            }
            if (! in_array($loader, $loaders, true)) {
                throw new OperationException('This version does not list the server’s detected loader.', 422);
            }
        }
        $contextPlatform = match ($context['software']) {
            'paper' => 'paper',
            'velocity' => 'velocity',
            'bungee', 'waterfall' => 'waterfall',
            default => null,
        };
        $selectedPlatform = $platform ?? $plan->file->platform;
        if ($providerId === 'hangar' && $contextPlatform !== null && $selectedPlatform !== null && $contextPlatform !== $selectedPlatform) {
            throw new OperationException('The selected Hangar platform does not match the detected server software.', 422);
        }
    }

    /** @param array<string, mixed> $context */
    private function compatibility(array $context, DownloadPlan $plan): string
    {
        $checks = 0;
        if (is_string($context['minecraft_version']) && $plan->version->gameVersions !== []) {
            $checks++;
        }
        if (is_string($context['loader']) && $plan->version->loaders !== []) {
            $checks++;
        }

        return $checks > 0 ? 'compatible' : 'unverified';
    }
}
