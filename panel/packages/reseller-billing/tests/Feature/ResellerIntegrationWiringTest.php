<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Tests\Feature;

use AegisOne\Contracts\Allocations\AssignsAllocations;
use AegisOne\Contracts\Backups\InitiatesBackups;
use AegisOne\Contracts\Databases\CreatesDatabases;
use AegisOne\Contracts\Servers\CreatesServers;
use AegisOne\Contracts\Servers\UpdatesServerBuild;
use AegisOne\Contracts\Servers\UpdatesServerDetails;
use AegisOne\Contracts\Users\DeletesUsers;
use AegisOne\Contracts\Users\UpdatesUsers;
use AegisOne\Tests\Integration\IntegrationTestCase;
use AegisOneExtensions\ResellerBilling\Actions\Allocations\AssignAllocationDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Backups\InitiateBackupDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Databases\CreateDatabaseDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Servers\CreateServerDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Servers\UpdateServerBuildDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Servers\UpdateServerDetailsDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Users\DeleteUserDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Users\UpdateUserDecorator;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(IntegrationTestCase::class, DatabaseTransactions::class);

test('the enabled extension wraps the core actions used by reseller pools', function (string $contract, string $decorator): void {
    expect($this->app->make($contract))->toBeInstanceOf($decorator);
})->with([
    'create server' => [CreatesServers::class, CreateServerDecorator::class],
    'update server build' => [UpdatesServerBuild::class, UpdateServerBuildDecorator::class],
    'update server details' => [UpdatesServerDetails::class, UpdateServerDetailsDecorator::class],
    'create database' => [CreatesDatabases::class, CreateDatabaseDecorator::class],
    'initiate backup' => [InitiatesBackups::class, InitiateBackupDecorator::class],
    'assign allocation' => [AssignsAllocations::class, AssignAllocationDecorator::class],
    'delete user' => [DeletesUsers::class, DeleteUserDecorator::class],
    'update user' => [UpdatesUsers::class, UpdateUserDecorator::class],
]);
