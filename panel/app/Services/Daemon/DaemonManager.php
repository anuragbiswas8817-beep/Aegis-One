<?php

declare(strict_types=1);

namespace AegisOne\Services\Daemon;

use AegisOne\Models\Node;
use AegisOne\Models\Server;

final class DaemonManager
{
    public function server(Server $server, ?Node $node = null): ServerClient
    {
        return ServerClient::forServer($server, $node);
    }

    public function node(Node $node): NodeClient
    {
        return NodeClient::forNode($node);
    }
}
