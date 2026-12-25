<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Account;

use Illuminate\Support\Facades\Hash;
use AegisOne\Actions\Users\CreateUser;
use AegisOne\Exceptions\Http\Base\InvalidPasswordProvidedException;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class UpdatePasswordRequest extends ClientApiRequest
{
    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', ...CreateUser::passwordRules()],
        ];
    }

    protected function passedValidation(): void
    {
        throw_unless(Hash::check($this->string('current_password')->toString(), $this->user()->password), InvalidPasswordProvidedException::class, trans('validation.internal.invalid_password'));
    }
}
