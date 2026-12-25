<?php

declare(strict_types=1);

namespace AegisOne\Events\Server;

use Illuminate\Queue\SerializesModels;
use AegisOne\Events\Event;
use AegisOne\Models\Server;

class Installed extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Server $server) {}
}
