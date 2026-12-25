<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Integration\Providers\SettingsServiceProviderTest;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Psr\Log\LoggerInterface;
use AegisOne\Models\Setting;
use AegisOne\Providers\SettingsServiceProvider;
use AegisOne\Tests\Integration\IntegrationTestCase;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

/** @param array<string, string> $settings */
function bootSettings(array $settings): void
{
    foreach ($settings as $key => $value) {
        Setting::put('settings::'.$key, $value);
    }

    (new SettingsServiceProvider(app()))->boot(app(Repository::class), app(Encrypter::class), app(LoggerInterface::class));
}

test('stored numbers take the integer type of the configuration they replace', function () {
    config()->set('mail.default', 'smtp');

    bootSettings([
        'mail:mailers:smtp:port' => '587',
        'aegisone:auth:2fa_required' => '2',
        'aegisone:guzzle:timeout' => '30',
        'aegisone:guzzle:connect_timeout' => '10',
    ]);

    expect(config('mail.mailers.smtp.port'))->toBe(587)
        ->and(config('aegisone.auth.2fa_required'))->toBe(2)
        ->and(config('aegisone.guzzle.timeout'))->toBe(30)
        ->and(config('aegisone.guzzle.connect_timeout'))->toBe(10);
});

test('stored booleans take the boolean type of the configuration they replace', function (string $stored, bool $expected) {
    bootSettings(['recaptcha:enabled' => $stored, 'aegisone:client_features:allocations:enabled' => $stored]);

    expect(config('recaptcha.enabled'))->toBe($expected)
        ->and(config('aegisone.client_features.allocations.enabled'))->toBe($expected);
})->with([['true', true], ['1', true], ['false', false], ['0', false]]);

test('stored values for keys without a typed default are kept as stored', function () {
    config()->set('aegisone.client_features.allocations.range_start', null);

    bootSettings(['aegisone:client_features:allocations:range_start' => '5000', 'app:name' => 'Test Panel']);

    expect(config('aegisone.client_features.allocations.range_start'))->toBe('5000')
        ->and(config('app.name'))->toBe('Test Panel');
});

test('stored null and encrypted values keep their meaning', function () {
    config()->set('mail.default', 'smtp');

    bootSettings([
        'mail:mailers:smtp:encryption' => 'null',
        'mail:mailers:smtp:password' => app(Encrypter::class)->encrypt('super-secret'),
    ]);

    expect(config('mail.mailers.smtp.encryption'))->toBeNull()
        ->and(config('mail.mailers.smtp.password'))->toBe('super-secret');
});

test('configuration without a stored setting is left unchanged', function () {
    bootSettings([]);

    expect(config('aegisone.auth.2fa_required'))->toBe(0)
        ->and(config('recaptcha.enabled'))->toBeBool();
});
