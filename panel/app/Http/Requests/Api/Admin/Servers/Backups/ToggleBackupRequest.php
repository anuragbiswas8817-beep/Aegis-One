<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers\Backups;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class ToggleBackupRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServerBackupsUpdate];
    }

    // No body; root-admin auth is inherited.
}
