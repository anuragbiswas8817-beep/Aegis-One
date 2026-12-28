<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use AegisOne\Models\Model;
use AegisOne\Models\Server;
use AegisOne\Models\User;

/** Persistent, server-scoped state for a queued extension operation. */
#[Guarded(['id', 'created_at', 'updated_at'])]
class MinecraftTask extends Model
{
    public const string QUEUED = 'queued';
    public const string RUNNING = 'running';
    public const string COMPLETED = 'completed';
    public const string FAILED = 'failed';
    public const string CANCELLED = 'cancelled';
    public const array ACTIVE = [self::QUEUED, self::RUNNING];

    protected $table = 'minecraft_tools_tasks';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'server_id' => 'integer',
            'requested_by' => 'integer',
            'payload' => 'array',
            'result' => 'array',
            'download_url' => 'encrypted',
            'expected_size' => 'integer',
            'progress' => 'float',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Public API output deliberately excludes payloads, results, and queue tokens. */
    public function toApiArray(): array
    {
        return [
            'id' => (string) $this->id,
            'uuid' => $this->uuid,
            'type' => $this->type,
            'status' => $this->status,
            'progress' => round((float) $this->progress, 2),
            'message' => $this->status_message,
            'error' => $this->error,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
