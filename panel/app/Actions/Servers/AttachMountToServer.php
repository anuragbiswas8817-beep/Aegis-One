<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use AegisOne\Contracts\Servers\AttachesMountsToServers;
use AegisOne\Models\Mount;
use AegisOne\Models\MountServer;
use AegisOne\Models\Server;

final class AttachMountToServer implements AttachesMountsToServers
{
    public function attach(Server $server, int $mountId): Mount
    {
        $mount = Mount::query()->availableToServer($server)->whereKey($mountId)->first();
        if ($mount === null) {
            throw (new ModelNotFoundException)->setModel(Mount::class);
        }

        (new MountServer)->forceFill(['mount_id' => $mount->id, 'server_id' => $server->id])->saveOrFail();

        return $mount;
    }
}
