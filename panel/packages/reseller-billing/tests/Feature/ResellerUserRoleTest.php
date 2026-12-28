<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

require_once __DIR__.'/../Support/helpers.php';

use AegisOne\Contracts\Users\UpdatesUsers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

test('a reseller account cannot be elevated to root administrator through user updates', function () {
    $user = User::factory()->create(['root_admin' => false]);
    Reseller::query()->create(['user_id' => $user->id, 'name' => 'Role guard']);
    $action = $this->app->make(UpdatesUsers::class);

    expect(fn () => $action->update($user, ['root_admin' => true]))->toThrow(DisplayException::class);
    expect($user->refresh()->root_admin)->toBeFalse();
});

test('an explicit demotion can repair a reseller account root flag', function () {
    $user = User::factory()->create(['root_admin' => true]);
    Reseller::query()->create(['user_id' => $user->id, 'name' => 'Role repair']);
    $action = $this->app->make(UpdatesUsers::class);

    $action->update($user, ['root_admin' => false]);

    expect($user->refresh()->root_admin)->toBeFalse();
});

test('ordinary user root administrator updates remain available', function () {
    $user = User::factory()->create(['root_admin' => false]);
    $action = $this->app->make(UpdatesUsers::class);

    $action->update($user, ['root_admin' => true]);

    expect($user->refresh()->root_admin)->toBeTrue();
});
