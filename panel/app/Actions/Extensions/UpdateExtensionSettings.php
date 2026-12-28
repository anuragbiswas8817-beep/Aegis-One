<?php

declare(strict_types=1);

namespace AegisOne\Actions\Extensions;

use AegisOne\Contracts\Extensions\UpdatesExtensionSettings;
use AegisOne\Services\Extensions\ExtensionSettingsDefinition;

final readonly class UpdateExtensionSettings implements UpdatesExtensionSettings
{
    public function update(ExtensionSettingsDefinition $definition, array $settings): array
    {
        $definition->update($settings);

        return $definition->schema();
    }
}
