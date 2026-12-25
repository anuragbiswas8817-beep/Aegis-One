<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\ApiKeys;

use AegisOne\Enum\Permissions;

class UpdateApiKeyRequest extends StoreApiKeyRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminApiKeysUpdate];
    }

    // Same input as creation; rules, actionInput() and getKeyPermissions() are inherited.
}
