<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Models\Server;

interface SendsServerCommands
{
    public function send(Server $server, string $command): void;
}
