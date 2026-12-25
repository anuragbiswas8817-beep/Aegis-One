<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;

interface TogglesServerInstallStatus
{
    /**
     * Flip a server between installed and installing. A server whose install
     * failed must be reinstalled instead.
     *
     * @throws DisplayException
     */
    public function toggle(Server $server): void;
}
