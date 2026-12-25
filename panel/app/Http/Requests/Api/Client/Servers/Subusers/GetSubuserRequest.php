<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Subusers;

use AegisOne\Enum\Permissions;

class GetSubuserRequest extends SubuserRequest
{
    /**
     * Confirm that a user is able to view subusers for the specified server.
     */
    public function permission(): string
    {
        return Permissions::UserRead->value;
    }
}
