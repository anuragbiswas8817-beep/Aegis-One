<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Servers;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Servers\UpdatesServerDetails;
use AegisOne\Extensions\Scribe\Attributes\ExtensionFieldsParam;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Servers\UpdateServerDetailsRequest;
use AegisOne\Http\Resources\Api\Admin\ServerResource;
use AegisOne\Models\Server;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Servers', 'Create, update, retrieve, and operate servers.')]
class DetailsController extends AdminApiController
{
    /**
     * Update server details.
     */
    #[Endpoint('Update server details', 'Updates a server name, owner, description, and external identifier.')]
    #[ResponseFromResource(ServerResource::class, Server::class, description: 'Server updated.', factoryStates: ['withRelationships'], resourceKey: 'server')]
    #[ExtensionFieldsParam]
    public function __invoke(UpdateServerDetailsRequest $request, UpdatesServerDetails $details, Server $server): ServerResource
    {
        $updated = $details->update(
            $server,
            $request->actionInput()
        );

        Activity::event('admin:server.details')
            ->subject($updated)
            ->property('name', $updated->name)
            ->log();

        return ServerResource::make($updated)->withExtensionFields();
    }
}
