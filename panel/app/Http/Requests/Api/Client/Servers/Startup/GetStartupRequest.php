<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Startup;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class GetStartupRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permissions::StartupRead->value;
    }
}
