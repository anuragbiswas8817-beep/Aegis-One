<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Integration\Actions\Servers\SendServerPowerTest;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use AegisOne\Contracts\Servers\SendsServerCommands;
use AegisOne\Contracts\Servers\SendsServerPower;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOne\Tests\Support\Fakes\FakeDaemonCommand;
use AegisOne\Tests\Support\Fakes\FakeDaemonPower;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

test('a power signal sent without the http api is logged on the server', function (): void {
    new FakeDaemonPower;
    $server = $this->createServerModel();

    $this->app->make(SendsServerPower::class)->send($server, 'restart');

    $this->assertActivityOn('server:power.restart', $server);
});

test('a command sent without the http api is logged on the server', function (): void {
    new FakeDaemonCommand;
    $server = $this->createServerModel();

    $this->app->make(SendsServerCommands::class)->send($server, 'say hi');

    expect($this->assertActivityOn('server:console.command', $server)->properties->get('command'))->toBe('say hi');
});
