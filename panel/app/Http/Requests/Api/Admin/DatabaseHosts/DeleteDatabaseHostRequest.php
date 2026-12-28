<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\DatabaseHosts;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class DeleteDatabaseHostRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminDatabaseHostsDelete];
    }
}
