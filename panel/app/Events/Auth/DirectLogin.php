<?php

declare(strict_types=1);

namespace AegisOne\Events\Auth;

use AegisOne\Events\Event;
use AegisOne\Models\User;

class DirectLogin extends Event
{
    public function __construct(public User $user, public bool $remember) {}
}
