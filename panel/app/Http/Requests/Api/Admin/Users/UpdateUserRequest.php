<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Users;

use AegisOne\Actions\Users\CreateUser;
use AegisOne\Enum\Permissions;
use AegisOne\Models\User;

class UpdateUserRequest extends StoreUserRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminUsersUpdate];
    }

    /**
     * Validation rules for updating a user.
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
