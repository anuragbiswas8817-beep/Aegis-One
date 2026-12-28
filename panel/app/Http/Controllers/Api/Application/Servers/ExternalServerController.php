<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Application\Servers;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Http\Controllers\Api\Application\ApplicationApiController;
use AegisOne\Http\Requests\Api\Application\Servers\GetExternalServerRequest;
use AegisOne\Http\Resources\Api\Application\ServerResource;
use AegisOne\Models\Server;

#[Group('Application API', 'Root administrator endpoints for managing panel resources using application API tokens.')]
#[Subgroup('Servers', 'Create, update, retrieve, manage, and delete servers.')]
class ExternalServerController extends ApplicationApiController
{
    /**
     * Retrieve a specific server from the database using its external ID.
     */
    #[Endpoint('Get server by external ID', 'Returns a single server by its external identifier.')]
    #[ResponseFromResource(ServerResource::class, Server::class, factoryStates: ['withRelationships'], resourceKey: 'server')]
    public function index(GetExternalServerRequest $request, string $external_id): ServerResource
    {
        $server = Server::query()->where('external_id', $external_id)->firstOrFail();

        return ServerResource::make($server);
    }
}
