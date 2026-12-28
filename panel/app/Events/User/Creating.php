<?php

declare(strict_types=1);

namespace AegisOne\Events\User;

use Illuminate\Queue\SerializesModels;
use AegisOne\Events\Event;
use AegisOne\Models\User;

class Creating extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public User $user) {}
}
