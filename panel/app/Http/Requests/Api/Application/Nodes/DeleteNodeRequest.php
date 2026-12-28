<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Nodes;

use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Services\Acl\Api\AdminAcl;

class DeleteNodeRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_NODES;

    protected int $permission = AdminAcl::WRITE;
}
