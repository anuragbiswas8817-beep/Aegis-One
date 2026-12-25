<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Settings;

use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Actions\Settings\ReplaceBrandLogo;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Settings\GetSettingsRequest;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Settings', 'View and update global panel settings.')]
class SettingsController extends AdminApiController
{
    private const array SETTINGS_EXAMPLE = [
        'general' => [
            'app:name' => 'AegisOne',
            'app:logo' => null,
            'aegisone:auth:2fa_required' => 0,
            'aegisone:client_features:avatars:enabled' => false,
            'app:locale' => 'en',
        ],
        'mail' => [
            'mail:default' => 'smtp',
            'mail:mailers:smtp:host' => 'mail.example.com',
            'mail:mailers:smtp:port' => 587,
            'mail:mailers:smtp:encryption' => 'tls',
            'mail:mailers:smtp:username' => 'panel@example.com',
            'mail:mailers:smtp:password' => '',
            'mail:from:address' => 'panel@example.com',
            'mail:from:name' => 'AegisOne',
        ],
        'advanced' => [
            'recaptcha:enabled' => false,
            'recaptcha:secret_key' => '',
            'recaptcha:website_key' => 'website',
            'aegisone:guzzle:timeout' => 15,
            'aegisone:guzzle:connect_timeout' => 5,
            'aegisone:client_features:allocations:enabled' => false,
            'aegisone:client_features:allocations:range_start' => null,
            'aegisone:client_features:allocations:range_end' => null,
        ],
        'meta' => [
            'load_environment_only' => false,
            'show_recaptcha_warning' => false,
        ],
    ];

    /**
     * Return current panel settings.
     */
    #[Endpoint('Get settings', 'Returns current general, mail, advanced, and metadata settings.')]
    #[ScribeResponse(self::SETTINGS_EXAMPLE, description: 'Settings returned.')]
    public function index(GetSettingsRequest $request): JsonResponse
    {
        return new JsonResponse([
            'general' => [
                'app:name' => config('app.name'),
                'app:logo' => ReplaceBrandLogo::url(),
                'aegisone:auth:2fa_required' => config('aegisone.auth.2fa_required'),
                'aegisone:client_features:avatars:enabled' => config('aegisone.client_features.avatars.enabled'),
                'app:locale' => config('app.locale'),
            ],
            'mail' => [
                'mail:default' => config('mail.default'),
                'mail:mailers:smtp:host' => config('mail.mailers.smtp.host'),
                'mail:mailers:smtp:port' => config('mail.mailers.smtp.port'),
                'mail:mailers:smtp:encryption' => config('mail.mailers.smtp.encryption'),
                'mail:mailers:smtp:username' => config('mail.mailers.smtp.username'),
                // Never return the SMTP password to the client.
                'mail:mailers:smtp:password' => '',
                'mail:from:address' => config('mail.from.address'),
                'mail:from:name' => config('mail.from.name'),
            ],
            'advanced' => [
                'recaptcha:enabled' => config('recaptcha.enabled'),
                'recaptcha:secret_key' => '',
                'recaptcha:website_key' => config('recaptcha.website_key'),
                'aegisone:guzzle:timeout' => config('aegisone.guzzle.timeout'),
                'aegisone:guzzle:connect_timeout' => config('aegisone.guzzle.connect_timeout'),
                'aegisone:client_features:allocations:enabled' => config('aegisone.client_features.allocations.enabled'),
                'aegisone:client_features:allocations:range_start' => config('aegisone.client_features.allocations.range_start'),
                'aegisone:client_features:allocations:range_end' => config('aegisone.client_features.allocations.range_end'),
            ],
            'meta' => [
                'load_environment_only' => config('aegisone.load_environment_only'),
                'show_recaptcha_warning' => config('recaptcha._shipped_secret_key') === config('recaptcha.secret_key')
                    || config('recaptcha._shipped_website_key') === config('recaptcha.website_key'),
            ],
        ]);
    }
}
