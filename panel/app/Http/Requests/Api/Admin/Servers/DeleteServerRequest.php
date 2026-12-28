<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers;

use AegisOne\Enum\Permissions;

class DeleteServerRequest extends ServerWriteRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServersDelete];
    }
}
