<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Services\Extensions\ExtensionSettingsRegistryTest;

use AegisOne\Services\Extensions\ExtensionSettingDefinition;
use AegisOne\Services\Extensions\ExtensionSettings;
use AegisOne\Services\Extensions\ExtensionSettingsDefinition;
use AegisOne\Services\Extensions\ExtensionSettingsRegistry;
use AegisOne\Tests\TestCase;

uses(TestCase::class);
test('registry stores and returns definitions by identifier', function () {
    $registry = new ExtensionSettingsRegistry();
    $definition = new ExtensionSettingsDefinition(new ExtensionSettings('demo'), [ExtensionSettingDefinition::make('flag', 'flag', true)]);
    expect($registry->has('demo'))->toBeFalse();
    expect($registry->get('demo'))->toBeNull();
    $registry->register('demo', $definition);
    expect($registry->has('demo'))->toBeTrue();
    expect($registry->get('demo'))->toBe($definition);
});
