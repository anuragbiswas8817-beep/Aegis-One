<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface DecompressesFiles
{
    public function decompress(Server $server, ?string $root, string $file): void;
}
