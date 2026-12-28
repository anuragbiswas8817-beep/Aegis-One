<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Users;

use AegisOne\Contracts\Users\DeletesUsers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerClient;

final readonly class DeleteUserDecorator implements DeletesUsers
{
    public function __construct(private DeletesUsers $inner) {}

    public function delete(User $user): ?bool
    {
        if (Reseller::query()->where('user_id', $user->id)->exists()) {
            throw new DisplayException('Remove this user’s reseller record and its clients or servers before deleting the account.');
        }
        if (ResellerClient::query()->where('user_id', $user->id)->exists()) {
            throw new DisplayException('Remove this user from the reseller before deleting the account.');
        }

        return $this->inner->delete($user);
    }
}
