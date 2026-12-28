<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

require_once __DIR__.'/../Support/helpers.php';

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\CreatesResellers;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

test('an existing server owner cannot be converted into a reseller with untracked servers', function () {
    $owner = User::factory()->create(['root_admin' => false]);
    resellerBillingCreateServer(['owner_id' => $owner->id]);
    $action = $this->app->make(CreatesResellers::class);

    expect(fn () => $action->create(['user_id' => $owner->id, 'name' => 'Untracked servers']))
        ->toThrow(DisplayException::class);
    expect(Reseller::query()->where('user_id', $owner->id)->exists())->toBeFalse();
});
