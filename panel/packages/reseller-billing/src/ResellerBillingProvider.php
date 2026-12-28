<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling;

use AegisOne\Contracts\Allocations\AssignsAllocations;
use AegisOne\Contracts\Backups\InitiatesBackups;
use AegisOne\Contracts\Databases\CreatesDatabases;
use AegisOne\Contracts\Servers\CreatesServers;
use AegisOne\Contracts\Servers\UpdatesServerBuild;
use AegisOne\Contracts\Servers\UpdatesServerDetails;
use AegisOne\Contracts\Users\DeletesUsers;
use AegisOne\Contracts\Users\UpdatesUsers;
use AegisOne\Extensions\ExtensionProvider;
use AegisOne\Models\Server;
use AegisOneExtensions\ResellerBilling\Actions\Allocations\AssignAllocationDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Backups\InitiateBackupDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Databases\CreateDatabaseDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Resellers\CreateReseller;
use AegisOneExtensions\ResellerBilling\Actions\Resellers\DeleteReseller;
use AegisOneExtensions\ResellerBilling\Actions\Resellers\SuspendReseller;
use AegisOneExtensions\ResellerBilling\Actions\Resellers\UpdateReseller;
use AegisOneExtensions\ResellerBilling\Actions\Servers\CreateServerDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Servers\UpdateServerBuildDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Servers\UpdateServerDetailsDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Users\DeleteUserDecorator;
use AegisOneExtensions\ResellerBilling\Actions\Users\UpdateUserDecorator;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\CreatesResellers;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\DeletesResellers;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ManagesResellerSuspension;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\UpdatesResellers;
use AegisOneExtensions\ResellerBilling\Fields\ServerFields;
use AegisOneExtensions\ResellerBilling\Services\ResellerPoolService;

final class ResellerBillingProvider extends ExtensionProvider
{
    public function register(): void
    {
        // These are package-local contracts. Core action contracts are wrapped in boot()
        // through ExtensionProvider's supported decorator API instead of being rebound.
        $this->app->bind(CreatesResellers::class, CreateReseller::class);
        $this->app->bind(UpdatesResellers::class, UpdateReseller::class);
        $this->app->bind(DeletesResellers::class, DeleteReseller::class);
        $this->app->bind(ManagesResellerSuspension::class, SuspendReseller::class);
        $this->app->bind(ChecksResellerPools::class, ResellerPoolService::class);
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->loadExtensionMigrations();
        $this->registerFields(Server::class, ServerFields::class);

        $this->wrapAction(CreatesServers::class, fn (CreatesServers $inner): CreatesServers => new CreateServerDecorator($inner, $this->app->make(ChecksResellerPools::class), $this->app->make(\AegisOne\Contracts\Servers\DeletesServers::class)));
        $this->wrapAction(UpdatesServerBuild::class, fn (UpdatesServerBuild $inner): UpdatesServerBuild => new UpdateServerBuildDecorator($inner, $this->app->make(ChecksResellerPools::class)));
        $this->wrapAction(UpdatesServerDetails::class, fn (UpdatesServerDetails $inner): UpdatesServerDetails => new UpdateServerDetailsDecorator($inner, $this->app->make(ChecksResellerPools::class)));
        $this->wrapAction(CreatesDatabases::class, fn (CreatesDatabases $inner): CreatesDatabases => new CreateDatabaseDecorator($inner, $this->app->make(ChecksResellerPools::class)));
        $this->wrapAction(InitiatesBackups::class, fn (InitiatesBackups $inner): InitiatesBackups => new InitiateBackupDecorator($inner, $this->app->make(ChecksResellerPools::class)));
        $this->wrapAction(AssignsAllocations::class, fn (AssignsAllocations $inner): AssignsAllocations => new AssignAllocationDecorator($inner, $this->app->make(ChecksResellerPools::class)));
        $this->wrapAction(DeletesUsers::class, fn (DeletesUsers $inner): DeletesUsers => new DeleteUserDecorator($inner));
        $this->wrapAction(UpdatesUsers::class, fn (UpdatesUsers $inner): UpdatesUsers => new UpdateUserDecorator($inner));
    }
}
