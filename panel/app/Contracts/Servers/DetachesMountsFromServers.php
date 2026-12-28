<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Models\Mount;
use AegisOne\Models\Server;

interface DetachesMountsFromServers
{
    public function detach(Server $server, Mount $mount): void;
}
