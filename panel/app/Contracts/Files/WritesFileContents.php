<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface WritesFileContents
{
    public function write(Server $server, string $path, string $contents): void;
}
