<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Servers;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Servers\UpdatesServerBuild;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Servers\UpdateServerBuildConfigurationRequest;
use AegisOne\Http\Resources\Api\Admin\ServerResource;
use AegisOne\Models\Server;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Servers', 'Create, update, retrieve, and operate servers.')]
class BuildController extends AdminApiController
{
    /**
     * Update server build configuration.
     */
    #[Endpoint('Update server build', 'Updates server limits, primary allocation, and feature limits.')]
    #[ResponseFromResource(ServerResource::class, Server::class, description: 'Server build updated.', factoryStates: ['withRelationships'], resourceKey: 'server')]
    public function __invoke(UpdateServerBuildConfigurationRequest $request, UpdatesServerBuild $build, Server $server): ServerResource
    {
        $server = $build->update($server, $request->actionInput());

        Activity::event('admin:server.build')
            ->subject($server)
            ->property('name', $server->name)
            ->log();

        return ServerResource::make($server);
    }
}
