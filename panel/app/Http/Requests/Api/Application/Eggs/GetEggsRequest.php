<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Eggs;

use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Services\Acl\Api\AdminAcl;

class GetEggsRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_EGGS;

    protected int $permission = AdminAcl::READ;
}
