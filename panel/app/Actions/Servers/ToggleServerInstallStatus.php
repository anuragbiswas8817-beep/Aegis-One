<?php

declare(strict_types=1);

namespace AegisOne\Actions\Servers;

use AegisOne\Contracts\Servers\TogglesServerInstallStatus;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;

final readonly class ToggleServerInstallStatus implements TogglesServerInstallStatus
{
    public function toggle(Server $server): void
    {
        if ($server->status === Server::STATUS_INSTALL_FAILED) {
            throw new DisplayException(trans('admin/server.exceptions.marked_as_failed'));
        }

        $server->forceFill([
            'status' => $server->isInstalled() ? Server::STATUS_INSTALLING : null,
        ])->saveOrFail();
    }
}
