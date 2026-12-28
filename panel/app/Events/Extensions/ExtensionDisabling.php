<?php

declare(strict_types=1);

namespace AegisOne\Events\Extensions;

use AegisOne\Events\Event;
use AegisOne\Services\Extensions\ExtensionManifest;

class ExtensionDisabling extends Event
{
    public function __construct(public ExtensionManifest $manifest) {}
}
