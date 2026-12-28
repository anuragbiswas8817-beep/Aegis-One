<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Models;

use AegisOne\Models\Model;
use AegisOne\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerClient extends Model
{
    protected $table = 'reseller_clients';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'reseller_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
