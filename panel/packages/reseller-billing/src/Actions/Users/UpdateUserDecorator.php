<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Users;

use AegisOne\Contracts\Users\UpdatesUsers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;
use AegisOneExtensions\ResellerBilling\Models\Reseller;

final readonly class UpdateUserDecorator implements UpdatesUsers
{
    public function __construct(private UpdatesUsers $inner) {}

    public function update(User $user, array $input): User
    {
        if (Reseller::query()->where('user_id', $user->id)->exists()) {
            $rootAdmin = $user->root_admin;
            if (array_key_exists('root_admin', $input)) {
                $rootAdmin = filter_var($input['root_admin'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
            if ($rootAdmin !== false) {
                throw new DisplayException('A reseller account cannot be a root administrator.');
            }
        }

        return $this->inner->update($user, $input);
    }
}
