<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class ServerWriteRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServersUpdate];
    }
}
