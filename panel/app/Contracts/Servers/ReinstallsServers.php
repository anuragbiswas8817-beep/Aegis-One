<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use Throwable;

interface ReinstallsServers
{
    /**
     * @throws DisplayException when the server skips its install script and is installed
     * @throws Throwable
     */
    public function reinstall(Server $server): Server;
}
