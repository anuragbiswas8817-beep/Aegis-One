<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Application\Nodes;

use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Nodes\CreatesNodes;
use AegisOne\Contracts\Nodes\DeletesNodes;
use AegisOne\Contracts\Nodes\UpdatesNodes;
use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Extensions\Scribe\Attributes\ExtensionFieldsParam;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Http\Controllers\Api\Application\ApplicationApiController;
use AegisOne\Http\Requests\Api\Application\Nodes\DeleteNodeRequest;
use AegisOne\Http\Requests\Api\Application\Nodes\GetNodeRequest;
use AegisOne\Http\Requests\Api\Application\Nodes\GetNodesRequest;
use AegisOne\Http\Requests\Api\Application\Nodes\StoreNodeRequest;
use AegisOne\Http\Requests\Api\Application\Nodes\UpdateNodeRequest;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Http\Resources\Api\Application\NodeResource;
use AegisOne\Models\Node;
use Spatie\QueryBuilder\QueryBuilder;
use Throwable;

#[Group('Application API', 'Root administrator endpoints for managing panel resources using application API tokens.')]
#[Subgroup('Nodes', 'Create, update, retrieve, and delete Wings nodes and their allocations.')]
class NodeController extends ApplicationApiController
{
    private const array ACTIVE_SERVERS_ERROR = [
        'errors' => [
            [
                'code' => 'HasActiveServersException',
                'status' => '400',
                'detail' => 'A node must have no servers linked to it in order to be deleted.',
            ],
        ],
    ];

    private const array CONFIGURATION_NOT_PERSISTED_ERROR = [
        'errors' => [
            [
                'code' => 'ConfigurationNotPersistedException',
                'status' => '400',
                'detail' => 'The daemon configuration has been updated, however there was an error encountered while attempting to automatically update the configuration file on the Daemon. You will need to manually update the configuration file (config.yml) for the daemon to apply these changes.',
            ],
        ],
    ];

    /**
     * Return all the nodes currently available on the Panel.
     */
    #[Endpoint('List nodes', 'Returns a paginated list of Wings nodes registered on the panel.')]
    #[QueryParam('per_page', 'integer', 'Number of nodes to return per page, up to 100.', required: false, example: 50)]
    #[QueryParam('filter[uuid]', 'string', 'Filter nodes by UUID.', required: false, example: '3d8dd7f9-07a1-4d65-8db0-8c8921f2f4f7')]
    #[QueryParam('filter[name]', 'string', 'Filter nodes by name.', required: false, example: 'Node 1')]
    #[QueryParam('filter[fqdn]', 'string', 'Filter nodes by fully qualified domain name.', required: false, example: 'node.example.com')]
    #[QueryParam('filter[daemon_token_id]', 'string', 'Filter nodes by daemon token identifier.', required: false, example: 'abcdefghijklmnop')]
    #[QueryParam('sort', 'string', 'Sort nodes by id, uuid, memory, or disk. Prefix with "-" for descending order.', required: false, example: '-id', enum: ['id', '-id', 'uuid', '-uuid', 'memory', '-memory', 'disk', '-disk'])]
    #[QueryParam('include', 'string', 'Comma-separated relationships to include. Supports "allocations", "location", "servers", "tags" (the games the node accepts), and "deployment_tags" (its reservations) when the key can read those resources. The tags need read access to eggs.', required: false, example: 'location,allocations', enum: ['allocations', 'location', 'servers', 'location,allocations', 'tags', 'deployment_tags', 'tags,deployment_tags'])]
    #[ResponseFromResource(NodeResource::class, Node::class, collection: true, factoryStates: ['withLocation'], resourceKey: 'node', paginate: 50)]
    public function index(GetNodesRequest $request): ApiResourceCollection
    {
        $nodes = QueryBuilder::for(Node::query()
            ->withSum('servers as sum_memory', 'memory')
            ->withSum('servers as sum_disk', 'disk'))
            ->allowedFilters(['uuid', 'name', 'fqdn', 'daemon_token_id'])
            ->allowedSorts(['id', 'uuid', 'memory', 'disk'])
            ->paginate($request->perPage());

        return NodeResource::collection($nodes);
    }

    /**
     * Return data for a single instance of a node.
     */
    #[Endpoint('Get node', 'Returns a single Wings node by internal numeric ID.')]
    #[QueryParam('include', 'string', 'Comma-separated relationships to include. Supports "allocations", "location", "servers", "tags" (the games the node accepts), and "deployment_tags" (its reservations) when the key can read those resources. The tags need read access to eggs.', required: false, example: 'location,allocations', enum: ['allocations', 'location', 'servers', 'location,allocations', 'tags', 'deployment_tags', 'tags,deployment_tags'])]
    #[ResponseFromResource(NodeResource::class, Node::class, factoryStates: ['withLocation'], resourceKey: 'node')]
    public function view(GetNodeRequest $request, Node $node): NodeResource
    {
        return NodeResource::make($node)->withExtensionFields();
    }

    /**
     * Create a new node on the Panel. Returns the created node and an HTTP/201
     * status response on success.
     */
    #[Endpoint('Create node', 'Creates a new Wings node and returns the created resource.')]
    #[ResponseFromResource(NodeResource::class, Node::class, status: 201, description: 'Node created.', factoryStates: ['withLocation'], resourceKey: 'node', meta: ['resource' => 'https://panel.example.test/api/application/nodes/1'])]
    #[ExtensionFieldsParam]
    public function store(StoreNodeRequest $request, CreatesNodes $nodes): JsonResponse
    {
        $node = $nodes->create($request->actionInput());

        return NodeResource::make($node)
            ->withExtensionFields()
            ->withMeta([
                'resource' => route('api.application.nodes.view', [
                    'node' => $node->id,
                ]),
            ])
            ->respond(201);
    }

    /**
     * Update an existing node on the Panel.
     *
     * @throws Throwable
     */
    #[Endpoint('Update node', 'Updates an existing Wings node by internal numeric ID.')]
    #[ResponseFromResource(NodeResource::class, Node::class, factoryStates: ['withLocation'], resourceKey: 'node')]
    #[ScribeResponse(self::CONFIGURATION_NOT_PERSISTED_ERROR, status: 400, description: 'The panel saved the node changes but could not persist the configuration to Wings.')]
    #[ExtensionFieldsParam]
    public function update(UpdateNodeRequest $request, UpdatesNodes $nodes, Node $node): NodeResource
    {
        $node = $nodes->update(
            $node,
            $request->actionInput(),
            $request->boolean('reset_secret')
        );

        return NodeResource::make($node)->withExtensionFields();
    }

    /**
     * Deletes a given node from the Panel as long as there are no servers
     * currently attached to it.
     *
     * @throws HasActiveServersException
     */
    #[Endpoint('Delete node', 'Deletes a Wings node by internal numeric ID when no servers are attached.')]
    #[ScribeResponse(status: 204, description: 'Node deleted.')]
    #[ScribeResponse(self::ACTIVE_SERVERS_ERROR, status: 400, description: 'The node has active servers attached.')]
    public function delete(DeleteNodeRequest $request, DeletesNodes $nodes, Node $node): JsonResponse
    {
        $nodes->delete($node);

        return new JsonResponse([], JsonResponse::HTTP_NO_CONTENT);
    }
}
