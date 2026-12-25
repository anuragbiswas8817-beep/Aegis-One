<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\ReadsServerLogs;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ReadServerLogs implements ReadsServerLogs
{
    public function read(Server $server, int $lines = self::MAX_LINES): array
    {
        return Daemon::server($server)->logs(max(1, min($lines, self::MAX_LINES)));
    }
}
