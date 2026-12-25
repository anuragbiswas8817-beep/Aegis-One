<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers\Backups;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class ListBackupsRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServerBackupsRead];
    }

    // No body; root-admin auth is inherited.
}
