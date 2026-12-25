<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Subusers;

use AegisOne\Actions\Subusers\CreateSubuser;
use AegisOne\Enum\Permissions;

class StoreSubuserRequest extends SubuserRequest
{
    public function permission(): string
    {
        return Permissions::UserCreate->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateSubuser::rules();
    }
}
