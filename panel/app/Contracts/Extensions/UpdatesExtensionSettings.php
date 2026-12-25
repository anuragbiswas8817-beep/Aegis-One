<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Extensions;

use AegisOne\Services\Extensions\ExtensionSettingsDefinition;

interface UpdatesExtensionSettings
{
    /**
     * @param  array<string, mixed>  $settings
     * @return list<ExtensionSettingField>
     */
    public function update(ExtensionSettingsDefinition $definition, array $settings): array;
}
