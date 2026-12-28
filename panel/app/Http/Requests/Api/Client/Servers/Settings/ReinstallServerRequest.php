<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Settings;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class ReinstallServerRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permissions::SettingsReinstall->value;
    }
}
