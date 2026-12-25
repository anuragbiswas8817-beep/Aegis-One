<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\DetachesMountsFromServers;
use AegisOne\Models\Mount;
use AegisOne\Models\MountServer;
use AegisOne\Models\Server;

final readonly class DetachMountFromServer implements DetachesMountsFromServers
{
    public function detach(Server $server, Mount $mount): void
    {
        MountServer::query()->where('mount_id', $mount->id)->where('server_id', $server->id)->delete();
    }
}
