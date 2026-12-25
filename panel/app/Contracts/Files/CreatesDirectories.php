<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface CreatesDirectories
{
    public function create(Server $server, string $name, string $root): void;
}
