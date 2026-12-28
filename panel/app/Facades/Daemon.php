<?php

declare(strict_types=1);

namespace AegisOne\Facades;

use Illuminate\Support\Facades\Facade;
use AegisOne\Models\Node;
use AegisOne\Models\Server;
use AegisOne\Services\Daemon\DaemonManager;
use AegisOne\Services\Daemon\NodeClient;
use AegisOne\Services\Daemon\ServerClient;

/**
 * @method static ServerClient server(Server $server, Node|null $node = null)
 * @method static NodeClient node(Node $node)
 *
 * @see DaemonManager
 */
class Daemon extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DaemonManager::class;
    }
}
