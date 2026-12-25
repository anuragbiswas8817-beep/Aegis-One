<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Servers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Backups\TogglesBackupLocks;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Servers\Backups\ToggleBackupRequest;
use AegisOne\Http\Resources\Api\Admin\BackupResource;
use AegisOne\Models\Backup;
use AegisOne\Models\Server;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Server Backups', 'Inspect and lock backups assigned to a server.')]
class ToggleBackupController extends AdminApiController
{
    /**
     * Toggle backup lock state.
     */
    #[Endpoint('Toggle server backup lock', 'Toggles whether a server backup is locked against deletion.')]
    #[ResponseFromResource(BackupResource::class, Backup::class, description: 'Server backup lock state toggled.', resourceKey: 'backup')]
    public function __invoke(ToggleBackupRequest $request, TogglesBackupLocks $toggle, Server $server, Backup $backup): BackupResource
    {
        if ($backup->server_id !== $server->id) {
            throw (new ModelNotFoundException)->setModel(Backup::class);
        }

        $backup = $toggle->toggle($backup);

        Activity::event('admin:server-backup.toggle-lock')
            ->subject($backup)
            ->property(['name' => $backup->name, 'locked' => $backup->is_locked])
            ->log();

        return BackupResource::make($backup);
    }
}
