<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Models\Server;

interface RebuildsServers
{
    public function rebuild(Server $server): void;
}
