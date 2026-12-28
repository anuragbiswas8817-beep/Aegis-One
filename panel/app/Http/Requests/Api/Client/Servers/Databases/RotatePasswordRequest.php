<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Databases;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class RotatePasswordRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    /**
     * Check that the user has permission to rotate the password.
     */
    public function permission(): string
    {
        return Permissions::DatabaseUpdate->value;
    }
}
