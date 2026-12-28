<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

function resellerAdminMakeUser(bool $rootAdmin = false): User
{
    return User::factory()->create(['root_admin' => $rootAdmin]);
}

test('the reseller admin API rejects a non-administrator session', function () {
    $this->actingAs(resellerAdminMakeUser());

    $this->getJson('/api/admin/extensions/reseller-billing/resellers')->assertForbidden();
});

test('a root administrator can create and list a reseller without granting root admin', function () {
    $this->actingAs(resellerAdminMakeUser(true));
    $user = resellerAdminMakeUser();

    $response = $this->postJson('/api/admin/extensions/reseller-billing/resellers', [
        'user_id' => $user->id,
        'name' => 'API reseller',
        'memory_limit' => 4096,
        'disk_limit' => 20480,
        'cpu_limit' => 400,
        'server_limit' => 5,
        'database_limit' => 5,
        'backup_limit' => 5,
        'allocation_limit' => 5,
    ]);
    $response->assertCreated()->assertJsonPath('attributes.name', 'API reseller');

    expect($user->refresh()->root_admin)->toBeFalse()
        ->and(Reseller::query()->where('user_id', $user->id)->exists())->toBeTrue();
    $this->getJson('/api/admin/extensions/reseller-billing/resellers')->assertOk()->assertJsonCount(1, 'data');
});

test('a reseller account cannot be created from an existing root administrator', function () {
    $this->actingAs(resellerAdminMakeUser(true));
    $administrator = resellerAdminMakeUser(true);

    $this->postJson('/api/admin/extensions/reseller-billing/resellers', [
        'user_id' => $administrator->id,
        'name' => 'Should not exist',
    ])->assertBadRequest();

    expect(Reseller::query()->where('user_id', $administrator->id)->exists())->toBeFalse();
});
