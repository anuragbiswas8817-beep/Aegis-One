<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Settings;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class UpdateAdvancedSettingsRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminSettingsUpdate];
    }

    /**
     * Validation rules for updating advanced settings.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'recaptcha:enabled' => ['required', 'in:true,false'],
            'recaptcha:secret_key' => ['nullable', 'string', 'max:191'],
            'recaptcha:website_key' => ['required', 'string', 'max:191'],
            'aegisone:guzzle:timeout' => ['required', 'integer', 'between:1,60'],
            'aegisone:guzzle:connect_timeout' => ['required', 'integer', 'between:1,60'],
            'aegisone:client_features:allocations:enabled' => ['required', 'in:true,false'],
            'aegisone:client_features:allocations:range_start' => [
                'nullable',
                'required_if:aegisone:client_features:allocations:enabled,true',
                'integer',
                'between:1024,65535',
            ],
            'aegisone:client_features:allocations:range_end' => [
                'nullable',
                'required_if:aegisone:client_features:allocations:enabled,true',
                'integer',
                'between:1024,65535',
                'gt:aegisone:client_features:allocations:range_start',
            ],
        ];
    }

    /** Rename fields to be more clear in error messages. */
    public function attributes(): array
    {
        return [
            'recaptcha:enabled' => 'reCAPTCHA Enabled',
            'recaptcha:secret_key' => 'reCAPTCHA Secret Key',
            'recaptcha:website_key' => 'reCAPTCHA Website Key',
            'aegisone:guzzle:timeout' => 'HTTP Request Timeout',
            'aegisone:guzzle:connect_timeout' => 'HTTP Connection Timeout',
            'aegisone:client_features:allocations:enabled' => 'Auto Create Allocations Enabled',
            'aegisone:client_features:allocations:range_start' => 'Starting Port',
            'aegisone:client_features:allocations:range_end' => 'Ending Port',
        ];
    }

    /**
     * Pull the settings keys for persistence, including empty fields as null.
     *
     * @param  list<string>|null  $only
     * @return AdvancedSettingsData
     */
    public function normalize(?array $only = null): array
    {
        $values = [
            'recaptcha:enabled' => $this->string('recaptcha:enabled')->toString(),
            'recaptcha:website_key' => $this->string('recaptcha:website_key')->toString(),
            'aegisone:guzzle:timeout' => $this->integer('aegisone:guzzle:timeout'),
            'aegisone:guzzle:connect_timeout' => $this->integer('aegisone:guzzle:connect_timeout'),
            'aegisone:client_features:allocations:enabled' => $this->string('aegisone:client_features:allocations:enabled')->toString(),
            'aegisone:client_features:allocations:range_start' => $this->input('aegisone:client_features:allocations:range_start') === null
                ? null
                : $this->integer('aegisone:client_features:allocations:range_start'),
            'aegisone:client_features:allocations:range_end' => $this->input('aegisone:client_features:allocations:range_end') === null
                ? null
                : $this->integer('aegisone:client_features:allocations:range_end'),
        ];

        if ($this->filled('recaptcha:secret_key')) {
            $values['recaptcha:secret_key'] = $this->string('recaptcha:secret_key')->toString();
        }

        return $values;
    }
}
