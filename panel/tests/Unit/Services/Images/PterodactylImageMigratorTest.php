<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Services\Images\PterodactylImageMigratorTest;

use RuntimeException;
use AegisOne\Services\Images\PterodactylImageMigrator;
use AegisOne\Tests\TestCase;

uses(TestCase::class);

test('rewrites every known runtime image reference', function (string $old, string $new): void {
    expect((new PterodactylImageMigrator)->image($old))->toBe($new)
        ->and((new PterodactylImageMigrator)->image($new))->toBe($new);
})->with([
    'rust game' => ['ghcr.io/aegisone/games:rust', 'ghcr.io/pterodactyl/games:rust'],
    'source game' => ['ghcr.io/aegisone/games:source', 'ghcr.io/pterodactyl/games:source'],
    'alpine installer' => ['ghcr.io/aegisone/installers:alpine', 'ghcr.io/pterodactyl/installers:alpine'],
    'debian installer' => ['ghcr.io/aegisone/installers:debian', 'ghcr.io/pterodactyl/installers:debian'],
    'debian yolk' => ['ghcr.io/aegisone/yolks:debian', 'ghcr.io/pterodactyl/yolks:debian'],
    'java 8' => ['ghcr.io/aegisone/yolks:java_8', 'ghcr.io/pterodactyl/yolks:java_8'],
    'java 11' => ['ghcr.io/aegisone/yolks:java_11', 'ghcr.io/pterodactyl/yolks:java_11'],
    'java 16' => ['ghcr.io/aegisone/yolks:java_16', 'ghcr.io/pterodactyl/yolks:java_16'],
    'java 17' => ['ghcr.io/aegisone/yolks:java_17', 'ghcr.io/pterodactyl/yolks:java_17'],
    'java 21' => ['ghcr.io/aegisone/yolks:java_21', 'ghcr.io/pterodactyl/yolks:java_21'],
    'java 23' => ['ghcr.io/aegisone/yolks:java_23', 'ghcr.io/pterodactyl/yolks:java_23'],
    'java 25' => ['ghcr.io/aegisone/yolks:java_25', 'ghcr.io/pterodactyl/yolks:java_25'],
]);

test('rewrites labels and values in both egg image formats', function (): void {
    $migrator = new PterodactylImageMigrator;

    expect($migrator->dockerImages([
        'Java 21' => 'ghcr.io/aegisone/yolks:java_21',
        'ghcr.io/aegisone/games:rust' => 'ghcr.io/aegisone/games:rust',
    ]))->toBe([
        'Java 21' => 'ghcr.io/pterodactyl/yolks:java_21',
        'ghcr.io/pterodactyl/games:rust' => 'ghcr.io/pterodactyl/games:rust',
    ])->and($migrator->dockerImages(['ghcr.io/aegisone/games:source']))->toBe([
        'ghcr.io/pterodactyl/games:source',
    ]);
});

test('preserves custom registries local images and unrelated values', function (): void {
    $migrator = new PterodactylImageMigrator;
    $images = [
        'Custom' => 'registry.example.com/team/java:21',
        'Local' => '~ghcr.io/aegisone/yolks:java_21',
        'Other' => 'ghcr.io/parkervcp/yolks:voice_mumble',
        'Application' => 'ghcr.io/aegisone/panel:latest',
    ];

    expect($migrator->dockerImages($images))->toBe($images)
        ->and($migrator->image('~ghcr.io/aegisone/yolks:java_21'))->toBe('~ghcr.io/aegisone/yolks:java_21')
        ->and($migrator->image('ghcr.io/aegisone/wings:latest'))->toBe('ghcr.io/aegisone/wings:latest')
        ->and($migrator->dockerImages(null))->toBeNull();
});

test('refuses to discard a colliding image label', function (): void {
    $migrator = new PterodactylImageMigrator;
    $images = [
        'ghcr.io/aegisone/games:rust' => 'ghcr.io/aegisone/games:rust',
        'ghcr.io/pterodactyl/games:rust' => 'ghcr.io/pterodactyl/games:rust',
    ];

    expect(fn () => $migrator->dockerImages($images))->toThrow(RuntimeException::class, 'duplicate docker image label');
});
