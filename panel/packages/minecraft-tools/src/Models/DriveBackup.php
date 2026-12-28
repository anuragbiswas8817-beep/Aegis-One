<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use AegisOne\Models\Model;
use AegisOne\Models\Server;
use AegisOne\Models\User;

/** Metadata for a Google Drive backup; OAuth credentials are never stored here. */
#[Guarded(['id', 'created_at', 'updated_at'])]
class DriveBackup extends Model
{
    public const string PENDING = 'pending';
    public const string RUNNING = 'running';
    public const string COMPLETED = 'completed';
    public const string FAILED = 'failed';
    public const string CANCELLED = 'cancelled';

    protected $table = 'minecraft_tools_drive_backups';

    protected function casts(): array
    {
        return [
            'server_id' => 'integer', 'requested_by' => 'integer', 'bytes' => 'integer',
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

    /** @return array<string,mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => (string) $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'status' => $this->status,
            'bytes' => (int) $this->bytes,
            'remote_id' => $this->remote_id,
            'local_path' => $this->local_path,
            'checksum' => $this->checksum,
            'error' => $this->error,
            'created_at' => $this->created_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
