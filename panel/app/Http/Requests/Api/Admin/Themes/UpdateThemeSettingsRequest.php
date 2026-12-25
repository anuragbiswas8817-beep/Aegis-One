<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Themes;

use Illuminate\Support\Facades\Validator;
use AegisOne\Rules\ValidExtensionSettings;
use AegisOne\Services\Extensions\ExtensionSettingsDefinition;
use AegisOne\Services\Extensions\ExtensionSettingValueGuard;

class UpdateThemeSettingsRequest extends UpdateThemeRequest
{
    /** @return ValidationRules */
    public function rules(): array
    {
        return ['settings' => ['bail', 'present', 'array', new ValidExtensionSettings]];
    }

    /**
     * The submitted values, checked against each setting's type and limits.
     *
     * @return array<string, mixed>
     */
    public function settings(ExtensionSettingsDefinition $definition): array
    {
        $input = $this->validated('settings');
        ExtensionSettingValueGuard::assertValues($input);

        $settings = Validator::make($input, $definition->validationRules())->validate();
        ExtensionSettingValueGuard::assertValues($settings);

        return $settings;
    }
}
