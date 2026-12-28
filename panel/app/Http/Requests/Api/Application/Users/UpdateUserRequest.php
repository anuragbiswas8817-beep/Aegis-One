<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Users;

use AegisOne\Actions\Users\CreateUser;
use AegisOne\Models\User;

class UpdateUserRequest extends StoreUserRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && (! $this->parameter('user', User::class)->root_admin || $this->canManageAdministrators());
    }

    /**
     * Return the validation rules for this request.
     *
     * @param  NormalizedValidationRules|null  $rules
     * @return ValidationRules
     */
    public function rules(?array $rules = null): array
    {
        return parent::rules(CreateUser::rules($this->parameter('user', User::class)));
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): User
    {
        return $this->parameter('user', User::class);
    }
}
