<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Models;

use AegisOne\Models\Model;
use AegisOne\Models\Server;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerServerSuspension extends Model
{
    protected $table = 'reseller_server_suspensions';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'reseller_id' => 'integer',
            'server_id' => 'integer',
            'suspended_at' => 'datetime',
        ];
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
