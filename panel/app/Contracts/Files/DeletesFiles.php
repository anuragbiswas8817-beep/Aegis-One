<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Files;

use AegisOne\Models\Server;

interface DeletesFiles
{
    /** @param array<mixed> $files */
    public function delete(Server $server, ?string $root, array $files): void;
}
