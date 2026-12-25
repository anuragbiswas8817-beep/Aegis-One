<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\SendsServerPower;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class SendServerPower implements SendsServerPower
{
    public function send(Server $server, string $signal): void
    {
        Daemon::server($server)->power($signal);

        Activity::event(mb_strtolower("server:power.{$signal}"))->subject($server)->log();
    }
}
