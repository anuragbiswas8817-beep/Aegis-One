<?php

declare(strict_types=1);

namespace AegisOne\Facades;

use Illuminate\Support\Facades\Facade;
use AegisOne\Services\Activity\ActivityLogTargetableService;

/**
 * @mixin ActivityLogTargetableService
 */
class LogTarget extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ActivityLogTargetableService::class;
    }
}
