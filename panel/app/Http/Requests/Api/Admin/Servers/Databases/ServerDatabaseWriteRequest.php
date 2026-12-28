<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers\Databases;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class ServerDatabaseWriteRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServerDatabasesUpdate];
    }
}
