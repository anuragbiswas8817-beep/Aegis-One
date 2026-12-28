<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Account;

use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class DisableTwoFactorRequest extends ClientApiRequest
{
    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
        ];
    }
}
