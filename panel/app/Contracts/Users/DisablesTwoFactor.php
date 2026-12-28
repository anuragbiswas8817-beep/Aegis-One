<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Users;

use AegisOne\Models\User;

interface DisablesTwoFactor
{
    public function disable(User $user): void;
}
