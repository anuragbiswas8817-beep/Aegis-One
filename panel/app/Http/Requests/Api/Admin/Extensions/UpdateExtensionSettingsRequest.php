<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Extensions;

use Illuminate\Support\Facades\Validator;
use AegisOne\Rules\ValidExtensionSettings;
use AegisOne\Services\Extensions\ExtensionSettingsDefinition;
use AegisOne\Services\Extensions\ExtensionSettingValueGuard;

class UpdateExtensionSettingsRequest extends UpdateExtensionRequest
{
    /** @return ValidationRules */
    public function rules(): array
    {
        return ['settings' => ['bail', 'present', 'array', new ValidExtensionSettings]];
    }

    /** @return array<string, mixed> */
    public function settings(ExtensionSettingsDefinition $definition): array
    {
        $input = $this->validated('settings');
        ExtensionSettingValueGuard::assertValues($input);

        $settings = Validator::make(
            $definition->withoutBlankSecrets($input),
            $definition->validationRules(),
        )->validate();
        ExtensionSettingValueGuard::assertValues($settings);

        return $settings;
    }
}
