<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Nodes;

use AegisOne\Enum\Permissions;

class GetNodeRequest extends GetNodesRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminNodesRead];
    }
}
