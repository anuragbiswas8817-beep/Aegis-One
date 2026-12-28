<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

require_once __DIR__.'/../Support/helpers.php';

use AegisOne\Contracts\Servers\TogglesServerSuspension;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOne\Tests\Support\Fakes\FakeDaemonServer;
use AegisOneExtensions\ResellerBilling\Actions\Resellers\SuspendReseller;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\DeletesResellers;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ManagesResellerSuspension;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerClient;
use AegisOneExtensions\ResellerBilling\Models\ResellerServerSuspension;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use RuntimeException;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

function resellerLifecycleMakeReseller(array $attributes = []): Reseller
{
    $user = User::factory()->create(['root_admin' => false]);

    return Reseller::query()->create([...[
        'user_id' => $user->id,
        'name' => 'Lifecycle reseller',
    ], ...$attributes]);
}

final class ResellerLifecycleToggleFake implements TogglesServerSuspension
{
    /** @var array<int, int> */
    public array $failSuspendAfter = [];

    /** @var array<int, int> */
    public array $failUnsuspendBefore = [];

    public function toggle(Server $server, string $action = TogglesServerSuspension::ACTION_SUSPEND): void
    {
        $suspending = $action === TogglesServerSuspension::ACTION_SUSPEND;
        $id = (int) $server->id;
        if (! $suspending && ($this->failUnsuspendBefore[$id] ?? 0) > 0) {
            $this->failUnsuspendBefore[$id]--;
            throw new RuntimeException('Injected unsuspension failure.');
        }

        $server->forceFill(['status' => $suspending ? Server::STATUS_SUSPENDED : null])->saveOrFail();
        if ($suspending && ($this->failSuspendAfter[$id] ?? 0) > 0) {
            $this->failSuspendAfter[$id]--;
            throw new RuntimeException('Injected suspension failure.');
        }
    }
}

function resellerLifecycleSuspensionAction(TogglesServerSuspension $toggle): ManagesResellerSuspension
{
    $pools = Mockery::mock(ChecksResellerPools::class);
    $pools->shouldReceive('lock')->zeroOrMoreTimes()->andReturnUsing(
        static fn ($reseller, $callback) => $callback(),
    );

    return new SuspendReseller($toggle, $pools);
}

beforeEach(function () {
    $this->daemon = new FakeDaemonServer;
});

test('a reseller with clients or servers cannot be deleted', function () {
    $reseller = resellerLifecycleMakeReseller();
    $client = User::factory()->create();
    ResellerClient::query()->create(['reseller_id' => $reseller->id, 'user_id' => $client->id]);
    $action = $this->app->make(DeletesResellers::class);

    expect(fn () => $action->delete($reseller))->toThrow(DisplayException::class);

    ResellerClient::query()->where('reseller_id', $reseller->id)->delete();
    resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    expect(fn () => $action->delete($reseller))->toThrow(DisplayException::class);
});

test('unsuspension restores only servers suspended by the reseller', function () {
    $reseller = resellerLifecycleMakeReseller();
    $active = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $alreadySuspended = resellerBillingCreateServer([
        'owner_id' => $reseller->user_id,
        'reseller_id' => $reseller->id,
        'status' => Server::STATUS_SUSPENDED,
    ]);
    $action = $this->app->make(ManagesResellerSuspension::class);

    $action->suspend($reseller, 'Pool review');
    expect($active->refresh()->isSuspended())->toBeTrue()
        ->and($alreadySuspended->refresh()->isSuspended())->toBeTrue()
        ->and(ResellerServerSuspension::query()->where('reseller_id', $reseller->id)->count())->toBe(1);

    $action->unsuspend($reseller);
    expect($active->refresh()->isSuspended())->toBeFalse()
        ->and($alreadySuspended->refresh()->isSuspended())->toBeTrue()
        ->and(ResellerServerSuspension::query()->where('reseller_id', $reseller->id)->count())->toBe(0);
});

test('a mid-run suspension failure compensates every server changed by the action', function () {
    $reseller = resellerLifecycleMakeReseller();
    $first = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $second = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $toggle = new ResellerLifecycleToggleFake;
    $toggle->failSuspendAfter[$second->id] = 1;
    $action = resellerLifecycleSuspensionAction($toggle);

    expect(fn () => $action->suspend($reseller))->toThrow(RuntimeException::class);

    expect($reseller->refresh()->isSuspended())->toBeFalse()
        ->and($first->refresh()->isSuspended())->toBeFalse()
        ->and($second->refresh()->isSuspended())->toBeFalse()
        ->and(ResellerServerSuspension::query()->where('reseller_id', $reseller->id)->count())->toBe(0);
});

test('failed compensation retains a marker and a later unsuspension can finish recovery', function () {
    $reseller = resellerLifecycleMakeReseller();
    $first = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $second = resellerBillingCreateServer(['owner_id' => $reseller->user_id, 'reseller_id' => $reseller->id]);
    $toggle = new ResellerLifecycleToggleFake;
    $toggle->failSuspendAfter[$second->id] = 1;
    $toggle->failUnsuspendBefore[$second->id] = 1;
    $action = resellerLifecycleSuspensionAction($toggle);

    expect(fn () => $action->suspend($reseller))->toThrow(RuntimeException::class);

    expect($reseller->refresh()->isSuspended())->toBeTrue()
        ->and($first->refresh()->isSuspended())->toBeFalse()
        ->and($second->refresh()->isSuspended())->toBeTrue()
        ->and(ResellerServerSuspension::query()->where('reseller_id', $reseller->id)->count())->toBe(1);

    $action->unsuspend($reseller);

    expect($reseller->refresh()->isSuspended())->toBeFalse()
        ->and($first->refresh()->isSuspended())->toBeFalse()
        ->and($second->refresh()->isSuspended())->toBeFalse()
        ->and(ResellerServerSuspension::query()->where('reseller_id', $reseller->id)->count())->toBe(0);
});
