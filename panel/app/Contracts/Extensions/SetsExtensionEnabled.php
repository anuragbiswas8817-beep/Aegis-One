<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Extensions;

use AegisOne\Services\Extensions\ExtensionManifest;

interface SetsExtensionEnabled
{
    public function setEnabled(string $identifier, bool $enabled, ?ExtensionManifest $manifest = null): void;
}
