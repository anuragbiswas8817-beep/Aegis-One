<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin;

use AegisOne\Enum\Permissions;

class GetVersionRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminVersionRead];
    }
}
