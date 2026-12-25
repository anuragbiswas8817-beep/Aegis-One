<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\RebuildsServers;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class RebuildServer implements RebuildsServers
{
    public function rebuild(Server $server): void
    {
        Daemon::server($server)->sync();
    }
}
