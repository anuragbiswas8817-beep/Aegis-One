<?php

declare(strict_types=1);

namespace AegisOne\Facades;

use Illuminate\Support\Facades\Facade;
use AegisOne\Services\Activity\ActivityLogService;

class Activity extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ActivityLogService::class;
    }
}
