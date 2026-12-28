<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface CopiesFiles
{
    public function copy(Server $server, string $location): void;
}
