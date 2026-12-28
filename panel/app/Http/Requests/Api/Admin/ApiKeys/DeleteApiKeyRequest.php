<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\ApiKeys;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class DeleteApiKeyRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminApiKeysDelete];
    }
}
