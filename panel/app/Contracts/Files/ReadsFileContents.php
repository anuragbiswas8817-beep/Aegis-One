<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Exceptions\Http\Server\FileSizeTooLargeException;
use AegisOne\Models\Server;

interface ReadsFileContents
{
    /**
     * Read a server file through Wings. The read is always bounded: without an
     * explicit limit the panel's configured maximum editable file size applies.
     *
     * @throws FileSizeTooLargeException
     * @throws DaemonConnectionException
     */
    public function read(Server $server, string $path, ?int $maxBytes = null): string;
}
