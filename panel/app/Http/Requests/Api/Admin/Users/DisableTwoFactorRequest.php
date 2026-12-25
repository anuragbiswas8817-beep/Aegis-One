<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Users;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class DisableTwoFactorRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminUsersUpdate];
    }

    // No body; root-admin auth is inherited.
}
