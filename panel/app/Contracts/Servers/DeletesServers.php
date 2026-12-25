<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Servers;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use Throwable;

interface DeletesServers
{
    public function withForce(bool $bool = true): self;

    /**
     * @throws Throwable
     * @throws DisplayException
     */
    public function delete(Server $server): void;
}
