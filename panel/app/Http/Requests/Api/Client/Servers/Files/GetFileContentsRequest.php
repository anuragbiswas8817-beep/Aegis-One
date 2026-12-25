<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Files;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class GetFileContentsRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    /**
     * Returns the permissions string indicating which permission should be used to
     * validate that the authenticated user has permission to perform this action aganist
     * the given resource (server).
     */
    public function permission(): string
    {
        return Permissions::FileReadContent->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'string', 'max:2048'],
        ];
    }
}
