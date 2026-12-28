<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use Illuminate\Support\Facades\Cache;
use AegisOne\Contracts\Servers\ReadsServerState;
use AegisOne\Data\ServerState;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ReadServerState implements ReadsServerState
{
    private const int CACHE_SECONDS = 20;

    public function read(Server $server): ServerState
    {
        $stats = Cache::remember(
            "resources:$server->uuid",
            now()->addSeconds(self::CACHE_SECONDS),
            fn (): array => Daemon::server($server)->details(),
        );

        return ServerState::fromDaemon($stats);
    }
}
