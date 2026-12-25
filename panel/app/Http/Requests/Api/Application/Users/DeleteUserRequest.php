<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Users;

use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Models\User;
use AegisOne\Services\Acl\Api\AdminAcl;

class DeleteUserRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_USERS;

    protected int $permission = AdminAcl::WRITE;

    public function authorize(): bool
    {
        return parent::authorize() && (! $this->parameter('user', User::class)->root_admin || $this->canManageAdministrators());
    }
}
