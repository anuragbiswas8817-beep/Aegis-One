<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Servers;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Servers\UpdatesServerStartup;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Servers\UpdateServerStartupRequest;
use AegisOne\Http\Resources\Api\Admin\ServerResource;
use AegisOne\Models\Server;
use AegisOne\Models\User;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Servers', 'Create, update, retrieve, and operate servers.')]
class StartupController extends AdminApiController
{
    /**
     * Update server startup configuration.
     */
    #[Endpoint('Update server startup', 'Updates the egg, Docker image, startup command, environment, and install-script behavior.')]
    #[ResponseFromResource(ServerResource::class, Server::class, description: 'Server startup updated.', factoryStates: ['withRelationships'], resourceKey: 'server')]
    public function __invoke(UpdateServerStartupRequest $request, UpdatesServerStartup $modification, Server $server): ServerResource
    {
        $server = $modification->update($server, $request->actionInput(), User::USER_LEVEL_ADMIN);

        Activity::event('admin:server.startup')
            ->subject($server)
            ->property('name', $server->name)
            ->log();

        return ServerResource::make($server);
    }
}
