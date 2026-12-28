<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use AegisOne\Models\Model;
use AegisOne\Models\Server;
use AegisOne\Models\User;

/** Persistent state for one staged artifact download. */
#[Guarded(['id', 'created_at', 'updated_at'])]
class MinecraftOperation extends Model
{
    public const string PENDING = 'pending';
    public const string STARTING = 'starting';
    public const string RUNNING = 'running';
    public const string COMPLETED = 'completed';
    public const string FAILED = 'failed';
    public const string CANCELLED = 'cancelled';

    public const array ACTIVE = [self::PENDING, self::STARTING, self::RUNNING];
    public const array SLOT_STATUSES = [self::STARTING, self::RUNNING];

    protected $table = 'minecraft_tools_operations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'server_id' => 'integer',
            'requested_by' => 'integer',
            'expected_size' => 'integer',
            'download_url' => 'encrypted',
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

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => (string) $this->id,
            'provider' => $this->provider,
            'project_id' => $this->project_id,
            'project_slug' => $this->project_slug,
            'project_name' => $this->project_name,
            'version_id' => $this->version_id,
            'version_name' => $this->version_name,
            'file_name' => $this->file_name,
            'directory' => $this->directory,
            'staging_path' => $this->staging_path,
            'status' => $this->status,
            'compatibility' => $this->compatibility,
            'progress' => round((float) $this->progress, 2),
            'expected_size' => $this->expected_size,
            'hash' => $this->hash_algorithm !== null && $this->expected_hash !== null
                ? ['algorithm' => $this->hash_algorithm, 'value' => $this->expected_hash]
                : null,
            'verification' => $this->status === self::COMPLETED ? 'size_verified' : 'not_verified',
            'error' => $this->error,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
