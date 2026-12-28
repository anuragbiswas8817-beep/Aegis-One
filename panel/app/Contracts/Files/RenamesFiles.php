<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface RenamesFiles
{
    /** @param array<mixed> $files */
    public function rename(Server $server, ?string $root, array $files): void;
}
