<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Allocations;

use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Services\Acl\Api\AdminAcl;

class DeleteAllocationRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_ALLOCATIONS;

    protected int $permission = AdminAcl::WRITE;
}
