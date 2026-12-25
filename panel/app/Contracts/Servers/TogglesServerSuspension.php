<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Models\Server;
use Throwable;

interface TogglesServerSuspension
{
    public const string ACTION_SUSPEND = 'suspend';

    public const string ACTION_UNSUSPEND = 'unsuspend';

    /** @throws Throwable */
    public function toggle(Server $server, string $action = self::ACTION_SUSPEND): void;
}
