<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Core;

use AegisOne\Events\Event;

interface ReceivesEvents
{
    public function handle(Event $notification): void;
}
