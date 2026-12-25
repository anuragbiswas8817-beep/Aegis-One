<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Models\Server;

interface ListsDirectories
{
    /**
     * @return list<DaemonFileObject>
     *
     * @throws DaemonConnectionException
     */
    public function list(Server $server, string $directory = '/'): array;
}
