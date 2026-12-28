<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Models;

use AegisOne\Models\Model;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reseller extends Model
{
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_SUSPENDED = 'suspended';

    public const string RESOURCE_NAME = 'reseller';

    protected $table = 'resellers';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'memory_limit' => 'integer',
            'disk_limit' => 'integer',
            'cpu_limit' => 'integer',
            'server_limit' => 'integer',
            'database_limit' => 'integer',
            'backup_limit' => 'integer',
            'allocation_limit' => 'integer',
            'allowed_node_ids' => 'array',
            'allowed_egg_tags' => 'array',
            'allow_console' => 'boolean',
            'allow_files' => 'boolean',
            'allow_sftp' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(ResellerClient::class);
    }

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class, 'reseller_id');
    }

    public function serverSuspensions(): HasMany
    {
        return $this->hasMany(ResellerServerSuspension::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }
}
