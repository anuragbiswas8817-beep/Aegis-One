<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

require_once __DIR__.'/../Support/helpers.php';

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Fields\ServerFields;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

function resellerOwnershipMakeReseller(User $user): Reseller
{
    return Reseller::query()->create(['user_id' => $user->id, 'name' => 'Ownership test reseller']);
}

function resellerOwnershipSave(Server $server, array $values, ChecksResellerPools $pools): void
{
    (new ServerFields)->save($server, $values, $pools);
}

test('an existing server cannot be assigned to a reseller through server fields', function () {
    $user = User::factory()->create(['root_admin' => false]);
    $reseller = resellerOwnershipMakeReseller($user);
    $server = resellerBillingCreateServer(['owner_id' => $user->id]);

    expect(fn () => resellerOwnershipSave($server, ['reseller_id' => $reseller->id], $this->app->make(ChecksResellerPools::class)))
        ->toThrow(DisplayException::class);
    expect($server->refresh()->getAttribute('reseller_id'))->toBeNull();
});

test('the creation field save persists ownership for the reseller owner', function () {
    $user = User::factory()->create(['root_admin' => false]);
    $reseller = resellerOwnershipMakeReseller($user);
    $server = resellerBillingCreateServer(['owner_id' => $user->id]);
    $server->wasRecentlyCreated = true;

    resellerOwnershipSave($server, ['reseller_id' => $reseller->id], $this->app->make(ChecksResellerPools::class));

    expect((int) $server->refresh()->getAttribute('reseller_id'))->toBe((int) $reseller->id);
});

test('the creation field save rejects an owner outside the reseller', function () {
    $resellerUser = User::factory()->create(['root_admin' => false]);
    $otherUser = User::factory()->create(['root_admin' => false]);
    $reseller = resellerOwnershipMakeReseller($resellerUser);
    $server = resellerBillingCreateServer(['owner_id' => $otherUser->id]);
    $server->wasRecentlyCreated = true;

    expect(fn () => resellerOwnershipSave($server, ['reseller_id' => $reseller->id], $this->app->make(ChecksResellerPools::class)))
        ->toThrow(DisplayException::class);
    expect($server->refresh()->getAttribute('reseller_id'))->toBeNull();
});
