<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Eggs;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetEggScriptRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminEggsRead];
    }
}
