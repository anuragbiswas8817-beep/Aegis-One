<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Network;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class GetNetworkRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    /**
     * Check that the user has permission to view the allocations for
     * this server.
     */
    public function permission(): string
    {
        return Permissions::AllocationRead->value;
    }
}
