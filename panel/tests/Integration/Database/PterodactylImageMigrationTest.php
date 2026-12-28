<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Integration\Database\PterodactylImageMigrationTest;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AegisOne\Tests\Integration\IntegrationTestCase;

uses(IntegrationTestCase::class);

beforeEach(function (): void {
    config()->set('database.connections.pterodactyl-image-migration', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);
    DB::setDefaultConnection('pterodactyl-image-migration');

    Schema::create('eggs', function (Blueprint $table): void {
        $table->increments('id');
        $table->json('docker_images')->nullable();
        $table->string('script_container');
    });
    Schema::create('servers', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('image');
    });
});

afterEach(function (): void {
    DB::setDefaultConnection('mysql');
    DB::purge('pterodactyl-image-migration');
});

function pterodactylImageMigration(): Migration
{
    static $migration = null;

    return $migration ??= require database_path('migrations/2026_12_25_000000_migrate_pterodactyl_images.php');
}

test('migrates exact stored images without touching custom or local images', function (): void {
    DB::table('eggs')->insert([
        [
            'id' => 1,
            'docker_images' => json_encode([
                'Java 21' => 'ghcr.io/aegisone/yolks:java_21',
                'ghcr.io/aegisone/games:rust' => 'ghcr.io/aegisone/games:rust',
            ], JSON_THROW_ON_ERROR),
            'script_container' => 'ghcr.io/aegisone/installers:alpine',
        ],
        [
            'id' => 2,
            'docker_images' => json_encode([
                'Custom' => 'registry.example.com/team/java:21',
                'Local' => '~ghcr.io/aegisone/yolks:java_21',
            ], JSON_THROW_ON_ERROR),
            'script_container' => 'registry.example.com/install:custom',
        ],
        ['id' => 3, 'docker_images' => null, 'script_container' => 'ghcr.io/aegisone/yolks:debian'],
    ]);
    DB::table('servers')->insert([
        ['id' => 1, 'image' => 'ghcr.io/aegisone/yolks:java_21'],
        ['id' => 2, 'image' => 'registry.example.com/team/game:1'],
        ['id' => 3, 'image' => '~ghcr.io/aegisone/games:rust'],
    ]);

    pterodactylImageMigration()->up();

    $eggs = DB::table('eggs')->orderBy('id')->get()->keyBy('id');
    $servers = DB::table('servers')->orderBy('id')->get()->keyBy('id');

    expect(json_decode($eggs[1]->docker_images, true, 512, JSON_THROW_ON_ERROR))->toBe([
        'Java 21' => 'ghcr.io/pterodactyl/yolks:java_21',
        'ghcr.io/pterodactyl/games:rust' => 'ghcr.io/pterodactyl/games:rust',
    ])->and($eggs[1]->script_container)->toBe('ghcr.io/pterodactyl/installers:alpine')
        ->and(json_decode($eggs[2]->docker_images, true, 512, JSON_THROW_ON_ERROR))->toBe([
            'Custom' => 'registry.example.com/team/java:21',
            'Local' => '~ghcr.io/aegisone/yolks:java_21',
        ])->and($eggs[2]->script_container)->toBe('registry.example.com/install:custom')
        ->and($eggs[3]->docker_images)->toBeNull()
        ->and($eggs[3]->script_container)->toBe('ghcr.io/pterodactyl/yolks:debian')
        ->and($servers[1]->image)->toBe('ghcr.io/pterodactyl/yolks:java_21')
        ->and($servers[2]->image)->toBe('registry.example.com/team/game:1')
        ->and($servers[3]->image)->toBe('~ghcr.io/aegisone/games:rust');

    $before = DB::table('eggs')->orderBy('id')->get()->toJson().DB::table('servers')->orderBy('id')->get()->toJson();
    pterodactylImageMigration()->up();
    expect(DB::table('eggs')->orderBy('id')->get()->toJson().DB::table('servers')->orderBy('id')->get()->toJson())->toBe($before);
});
