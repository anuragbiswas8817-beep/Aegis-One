<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Servers;

use AegisOne\Enum\Permissions;

class StoreServerMountRequest extends ServerWriteRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminServerMountsCreate];
    }

    /**
     * Validation rules for attaching a mount to a server.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'mount_id' => ['required', 'integer', 'exists:mounts,id'],
        ];
    }
}
