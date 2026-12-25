<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers;

use AegisOne\Enum\Permissions;

class GetServerRequest extends GetServersRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServersRead];
    }
}
