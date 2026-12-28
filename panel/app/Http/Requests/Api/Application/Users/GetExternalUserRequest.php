<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Users;

use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Services\Acl\Api\AdminAcl;

class GetExternalUserRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_USERS;

    protected int $permission = AdminAcl::READ;
}
