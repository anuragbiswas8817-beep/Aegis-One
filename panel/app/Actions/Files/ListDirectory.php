<?php

declare(strict_types=1);

namespace AegisOne\Actions\Files;

use AegisOne\Contracts\Files\ListsDirectories;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ListDirectory implements ListsDirectories
{
    public function list(Server $server, string $directory = '/'): array
    {
        return Daemon::server($server)->files()->getDirectory($directory);
    }
}
