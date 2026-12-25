<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Users;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetUsersRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminUsersRead];
    }
}
