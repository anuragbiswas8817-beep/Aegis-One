<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use Illuminate\Support\Facades\DB;
use AegisOne\Contracts\Servers\ReinstallsServers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Facades\Activity;
use AegisOne\Facades\Daemon;
use AegisOne\Models\Server;

final readonly class ReinstallServer implements ReinstallsServers
{
    public function reinstall(Server $server): Server
    {
        throw_unless($server->canBeReinstalled(), DisplayException::class, trans('admin/server.exceptions.skipping_install_script'));

        DB::transaction(function () use ($server): void {
            $server->fill(['status' => Server::STATUS_INSTALLING])->save();
            Daemon::server($server)->reinstall();
        });

        Activity::event('server:reinstall')->subject($server)->log();

        return $server;
    }
}
