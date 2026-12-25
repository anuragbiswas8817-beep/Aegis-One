<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Themes;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetThemesRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminThemesRead];
    }
}
