<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Extensions\PterodactylCompatibilityTest;

use AegisOne\Tests\TestCase;

uses(TestCase::class);

test('Pterodactyl extension API names resolve to the AegisOne implementations', function (): void {
    $provider = 'Pterodactyl\\Extensions\\ExtensionProvider';
    $contract = 'Pterodactyl\\Contracts\\Extensions\\InstallsExtensions';

    expect(class_exists($provider))->toBeTrue()
        ->and(is_a($provider, 'AegisOne\\Extensions\\ExtensionProvider', true))->toBeTrue()
        ->and(interface_exists($contract))->toBeTrue()
        ->and(is_a($contract, 'AegisOne\\Contracts\\Extensions\\InstallsExtensions', true))->toBeTrue();
});
