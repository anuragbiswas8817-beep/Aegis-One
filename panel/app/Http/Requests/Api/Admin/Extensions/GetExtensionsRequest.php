<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Extensions;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetExtensionsRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminExtensionsRead];
    }
}
