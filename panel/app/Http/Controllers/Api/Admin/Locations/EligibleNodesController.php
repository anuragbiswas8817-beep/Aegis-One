<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Locations;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Locations\GetLocationRequest;
use AegisOne\Http\Resources\Api\Admin\NodeResource;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Models\Location;
use AegisOne\Models\Node;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Locations', 'Create, update, retrieve, and delete physical or logical deployment locations.')]
class EligibleNodesController extends AdminApiController
{
    /**
     * List nodes eligible for location.
     */
    #[Endpoint('List eligible location nodes', 'Returns nodes assigned to a location that can be selected for location-scoped workflows.')]
    #[ResponseFromResource(NodeResource::class, Node::class, description: 'Eligible nodes returned.', collection: true, factoryStates: ['withLocation'], resourceKey: 'node')]
    public function __invoke(GetLocationRequest $request, Location $location): ApiResourceCollection
    {
        return NodeResource::collection($location->nodes);
    }
}
