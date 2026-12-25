<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers;

use AegisOne\Enum\Permissions;

class DeleteServerMountRequest extends ServerWriteRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServerMountsDelete];
    }
}
