<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Nodes\Allocations;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetAllocationsRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminAllocationsRead];
    }
}
