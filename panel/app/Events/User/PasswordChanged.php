<?php

declare(strict_types=1);

namespace AegisOne\Events\User;

use Illuminate\Foundation\Events\Dispatchable;
use AegisOne\Models\User;

final readonly class PasswordChanged
{
    use Dispatchable;

    public function __construct(public User $user) {}
}
