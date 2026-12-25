<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Eggs\Variables;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class DeleteVariableRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminEggVariablesDelete];
    }
}
