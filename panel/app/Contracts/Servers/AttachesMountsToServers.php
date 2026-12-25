<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Models\Mount;
use AegisOne\Models\Server;

interface AttachesMountsToServers
{
    public function attach(Server $server, int $mountId): Mount;
}
