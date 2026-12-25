<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers;

use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class SendCommandRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    /**
     * Determine if the API user has permission to perform this action.
     */
    public function permission(): string
    {
        return Permissions::ControlConsole->value;
    }

    /**
     * Rules to validate this request against.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'command' => ['required', 'string', 'min:1'],
        ];
    }
}
