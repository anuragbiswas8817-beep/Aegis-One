<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\UpdatesServerDockerImage;
use AegisOne\Facades\Activity;
use AegisOne\Models\Server;

final readonly class UpdateServerDockerImage implements UpdatesServerDockerImage
{
    public function update(Server $server, string $image): Server
    {
        $original = $server->image;
        $server->forceFill(['image' => $image])->saveOrFail();

        if ($original !== $image) {
            Activity::event('server:startup.image')
                ->subject($server)
                ->property(['old' => $original, 'new' => $image])
                ->log();
        }

        return $server;
    }
}
