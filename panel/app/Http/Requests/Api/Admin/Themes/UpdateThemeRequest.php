<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Themes;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class UpdateThemeRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminThemesUpdate];
    }
}
