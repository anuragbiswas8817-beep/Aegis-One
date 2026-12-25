<?php

declare(strict_types=1);

namespace AegisOne\Events\Auth;

use Illuminate\Queue\SerializesModels;
use AegisOne\Events\Event;

class FailedPasswordReset extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public string $ip, public string $email) {}
}
