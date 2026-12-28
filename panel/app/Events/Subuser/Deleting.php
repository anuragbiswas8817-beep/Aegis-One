<?php

declare(strict_types=1);

namespace AegisOne\Events\Subuser;

use Illuminate\Queue\SerializesModels;
use AegisOne\Events\Event;
use AegisOne\Models\Subuser;

class Deleting extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Subuser $subuser) {}
}
