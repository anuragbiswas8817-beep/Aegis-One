<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Settings;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class SendTestMailRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminSettingsUpdate];
    }
}
