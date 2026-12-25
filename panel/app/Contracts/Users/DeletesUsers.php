<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Users;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;

interface DeletesUsers
{
    /**
     * A user who owns servers is not deleted.
     *
     * @throws DisplayException
     */
    public function delete(User $user): ?bool;
}
