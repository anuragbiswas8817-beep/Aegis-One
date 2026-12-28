<?php

declare(strict_types=1);

namespace AegisOne\Events\Extensions;

use AegisOne\Events\Event;

class ExtensionRemoved extends Event
{
    public function __construct(public string $identifier) {}
}
