<?php

declare(strict_types=1);

namespace AegisOne\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'mount_server')]
#[WithoutIncrementing]
#[WithoutTimestamps]
class MountServer extends Model
{
    protected $primaryKey;
}
