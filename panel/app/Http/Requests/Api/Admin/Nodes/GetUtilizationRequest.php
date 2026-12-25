<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Nodes;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetUtilizationRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminNodesRead];
    }
}
