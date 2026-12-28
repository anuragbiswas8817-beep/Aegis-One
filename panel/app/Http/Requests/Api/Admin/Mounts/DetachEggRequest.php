<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Mounts;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class DetachEggRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminMountsUpdate];
    }
}
