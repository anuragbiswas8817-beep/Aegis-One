<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

require_once __DIR__.'/../Support/helpers.php';

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Backup;
use AegisOne\Models\Database as ServerDatabase;
use AegisOne\Models\Egg;
use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

function resellerPoolMakeReseller(array $attributes = []): Reseller
{
    $user = User::factory()->create(['root_admin' => false]);

    return Reseller::query()->create([...[
        'user_id' => $user->id,
        'name' => 'Pool test reseller',
    ], ...$attributes]);
}

beforeEach(function () {
    $this->pools = $this->app->make(ChecksResellerPools::class);
});

test('usage is aggregated from reseller server rows and their related records', function () {
    $reseller = resellerPoolMakeReseller();
    $server = resellerBillingCreateServer([
        'owner_id' => $reseller->user_id,
        'reseller_id' => $reseller->id,
        'memory' => 1024,
        'disk' => 2048,
        'cpu' => 100,
    ]);
    ServerDatabase::factory()->for($server)->create();
    Backup::factory()->for($server)->create();
    Allocation::factory()->forServer($server)->create();

    expect($this->pools->usage($reseller))->toMatchArray([
        'servers' => 1,
        'memory' => 1024,
        'disk' => 2048,
        'cpu' => 100,
        'databases' => 1,
        'backups' => 1,
        'allocations' => 2,
    ]);
});

test('failed backup attempts do not consume the reseller backup allowance', function () {
    $reseller = resellerPoolMakeReseller();
    $server = resellerBillingCreateServer([
        'owner_id' => $reseller->user_id,
        'reseller_id' => $reseller->id,
    ]);
    Backup::factory()->for($server)->create([
        'is_successful' => false,
        'completed_at' => now(),
    ]);

    expect($this->pools->usage($reseller)['backups'])->toBe(0);
});

test('reseller servers reject zero memory disk and cpu instead of inheriting core unlimited values', function () {
    $reseller = resellerPoolMakeReseller();
    $egg = Egg::factory()->create();
    $input = [
        'owner_id' => $reseller->user_id,
        'egg_id' => $egg->id,
        'memory' => 0,
        'disk' => 1024,
        'cpu' => 100,
        'database_limit' => 0,
        'backup_limit' => 0,
        'allocation_limit' => 0,
        'environment' => [],
    ];

    expect(fn () => $this->pools->checkServer($reseller, $input))->toThrow(ValidationException::class);
});

test('a server owned by another user cannot be assigned to a reseller', function () {
    $reseller = resellerPoolMakeReseller();
    $egg = Egg::factory()->create();
    $input = [
        'owner_id' => User::factory()->create()->id,
        'egg_id' => $egg->id,
        'memory' => 512,
        'disk' => 512,
        'cpu' => 100,
        'database_limit' => 0,
        'backup_limit' => 0,
        'allocation_limit' => 0,
        'environment' => [],
    ];

    expect(fn () => $this->pools->checkServer($reseller, $input))->toThrow(DisplayException::class);
});

test('null feature limits are rejected rather than becoming unlimited database access', function () {
    $reseller = resellerPoolMakeReseller();
    $egg = Egg::factory()->create();
    $input = [
        'owner_id' => $reseller->user_id,
        'egg_id' => $egg->id,
        'memory' => 512,
        'disk' => 512,
        'cpu' => 100,
        'database_limit' => null,
        'backup_limit' => 0,
        'allocation_limit' => 0,
        'environment' => [],
    ];

    expect(fn () => $this->pools->checkServer($reseller, $input))->toThrow(ValidationException::class);
});

test('an administrator override returns a warning and still normalizes feature limits to integers', function () {
    $reseller = resellerPoolMakeReseller(['server_limit' => 1]);
    resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $egg = Egg::factory()->create();
    $check = $this->pools->checkServer($reseller, [
        'owner_id' => $reseller->user_id,
        'egg_id' => $egg->id,
        'memory' => 512,
        'disk' => 512,
        'cpu' => 100,
        'database_limit' => '2',
        'backup_limit' => 0,
        'allocation_limit' => 0,
        'environment' => [],
    ], adminOverride: true);

    expect($check->warnings)->not->toBeEmpty()
        ->and($check->input['database_limit'])->toBe(2)
        ->and($check->input['reseller_id'])->toBe($reseller->id);
});

test('feature capacity checks cover actual usage and support an explicit admin override', function () {
    $reseller = resellerPoolMakeReseller(['database_limit' => 1]);
    $server = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    ServerDatabase::factory()->for($server)->create();

    expect(fn () => $this->pools->assertFeatureCapacity($reseller, 'databases'))->toThrow(DisplayException::class);
    expect($this->pools->assertFeatureCapacity($reseller, 'databases', adminOverride: true))->not->toBeEmpty();
});

test('a server from another reseller is rejected before any write', function () {
    $first = resellerPoolMakeReseller();
    $second = resellerPoolMakeReseller();
    $server = resellerBillingCreateServer(['owner_id' => $first->user_id, 'reseller_id' => $first->id]);

    expect(fn () => $this->pools->checkServer($second, [], $server))->toThrow(DisplayException::class);
});
