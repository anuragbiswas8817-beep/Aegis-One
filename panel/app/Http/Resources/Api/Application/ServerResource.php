<?php

declare(strict_types=1);

namespace AegisOne\Http\Resources\Api\Application;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use AegisOne\Extensions\Scribe\Attributes\ResponseField;
use AegisOne\Http\Resources\Api\ApiResource;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Http\Resources\Api\Includes\IncludedResource;
use AegisOne\Http\Resources\Api\NullResource;
use AegisOne\Models\Egg;
use AegisOne\Models\Location;
use AegisOne\Models\Node;
use AegisOne\Models\Server;
use AegisOne\Models\ServerTransfer;
use AegisOne\Models\User;
use AegisOne\Services\Acl\Api\AdminAcl;
use AegisOne\Services\Servers\EnvironmentService;
use UnexpectedValueException;

/**
 * @extends ApplicationResource<Server>
 */
#[ResponseField('description', nullable: true)]
#[ResponseField('feature_limits.databases', 'integer', example: 0, nullable: true)]
#[ResponseField('feature_limits.allocations', 'integer', example: 0, nullable: true)]
#[ResponseField('feature_limits.backups', 'integer', example: 0, nullable: true)]
#[ResponseField('container.environment', schema: ['type' => 'object', 'additionalProperties' => ['nullable' => true, 'oneOf' => [['type' => 'string'], ['type' => 'number'], ['type' => 'boolean']]], 'example' => ['SERVER_JARFILE' => 'server.jar']])]
class ServerResource extends ApplicationResource
{
    protected array $eagerLoads = ['egg.variables', 'serverVariables', 'location'];

    protected array $includeRelations = [
        'allocations' => ['relation' => 'allocations', 'resource' => AllocationResource::class, 'ability' => AdminAcl::RESOURCE_ALLOCATIONS],
        'subusers' => ['relation' => 'subusers', 'resource' => SubuserResource::class, 'ability' => AdminAcl::RESOURCE_USERS],
        'user' => ['relation' => 'user', 'resource' => UserResource::class, 'ability' => AdminAcl::RESOURCE_USERS],
        'egg' => ['relation' => 'egg', 'resource' => EggResource::class, 'ability' => AdminAcl::RESOURCE_EGGS],
        'location' => ['relation' => 'location', 'resource' => LocationResource::class, 'ability' => AdminAcl::RESOURCE_LOCATIONS],
        'node' => ['relation' => 'node', 'resource' => NodeResource::class, 'ability' => AdminAcl::RESOURCE_NODES],
        'databases' => ['relation' => 'databases', 'resource' => ServerDatabaseResource::class, 'ability' => AdminAcl::RESOURCE_SERVER_DATABASES],
        'transfer' => ['relation' => 'transfer', 'resource' => ServerTransferResource::class, 'ability' => AdminAcl::RESOURCE_SERVERS],
    ];

    protected array $availableIncludes = [
        'allocations',
        'user',
        'subusers',
        'egg',
        'variables',
        'location',
        'node',
        'databases',
        'transfer',
    ];

    public function resourceName(): string
    {
        return Server::RESOURCE_NAME;
    }

    public function toArray(Request $request): array
    {
        $server = $this->resource;

        return [
            'id' => $server->getKey(),
            'external_id' => $server->external_id,
            'uuid' => $server->uuid,
            'identifier' => $server->uuidShort,
            'name' => $server->name,
            'description' => $server->description,
            'status' => $server->status,
            // This field is deprecated, please use "status".
            'suspended' => $server->isSuspended(),
            'limits' => [
                'memory' => $server->memory,
                'swap' => $server->swap,
                'disk' => $server->disk,
                'io' => $server->io,
                'cpu' => $server->cpu,
                'threads' => $server->threads,
                'oom_disabled' => $server->oom_disabled,
            ],
            'feature_limits' => [
                'databases' => $server->database_limit,
                'allocations' => $server->allocation_limit,
                'backups' => $server->backup_limit,
            ],
            'user' => $server->owner_id,
            'node' => $server->node_id,
            'allocation' => $server->allocation_id,
            'egg' => $server->egg_id,
            'container' => [
                'startup_command' => $server->startup,
                'image' => $server->image,
                // This field is deprecated, please use "status".
                'installed' => $server->isInstalled() ? 1 : 0,
                'environment' => App::make(EnvironmentService::class)->forServer($server),
                'skip_scripts' => $server->skip_scripts,
            ],
            'relationships' => [],
            $server->getUpdatedAtColumn() => $this->formatTimestamp($server->updated_at),
            $server->getCreatedAtColumn() => $this->formatTimestamp($server->created_at),
            ...$this->extensionFields($server),
        ];
    }

    protected function resolveInclude(string $include): ?IncludedResource
    {
        return match ($include) {
            'allocations' => $this->includeAllocations(),
            'user' => $this->includeUser(),
            'subusers' => $this->includeSubusers(),
            'egg' => $this->includeEgg(),
            'variables' => $this->includeVariables(),
            'location' => $this->includeLocation(),
            'node' => $this->includeNode(),
            'databases' => $this->includeDatabases(),
            'transfer' => $this->includeTransfer(),
            default => parent::resolveInclude($include),
        };
    }

    private function includeAllocations(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_ALLOCATIONS)) {
            return $this->null();
        }

        return $this->items($this->resource->loadMissing('allocations')->allocations, AllocationResource::class, 'allocation');
    }

    private function includeSubusers(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_USERS)) {
            return $this->null();
        }

        return $this->items($this->resource->loadMissing('subusers')->subusers, SubuserResource::class, 'subuser');
    }

    /**
     * @return ApiResource<User>|NullResource
     */
    private function includeUser(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_USERS)) {
            return $this->null();
        }

        return $this->item($this->resource->loadMissing('user')->user, UserResource::class, 'user');
    }

    /**
     * @return ApiResource<Egg>|NullResource
     */
    private function includeEgg(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_EGGS)) {
            return $this->null();
        }

        $egg = $this->resource->loadMissing('egg')->egg ?? throw new UnexpectedValueException('The server does not have an egg.');

        return $this->item($egg, EggResource::class, 'egg');
    }

    private function includeVariables(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_SERVERS)) {
            return $this->null();
        }

        return $this->items($this->resource->resolvedVariables(), ServerVariableResource::class, 'server_variable');
    }

    /**
     * @return ApiResource<Location>|NullResource
     */
    private function includeLocation(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_LOCATIONS)) {
            return $this->null();
        }

        $location = $this->resource->loadMissing('location')->location ?? throw new UnexpectedValueException('The server does not have a location.');

        return $this->item($location, LocationResource::class, 'location');
    }

    /**
     * @return ApiResource<Node>|NullResource
     */
    private function includeNode(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_NODES)) {
            return $this->null();
        }

        return $this->item($this->resource->loadMissing('node')->node, NodeResource::class, 'node');
    }

    private function includeDatabases(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_SERVER_DATABASES)) {
            return $this->null();
        }

        return $this->items($this->resource->loadMissing('databases')->databases, ServerDatabaseResource::class, 'databases');
    }

    /**
     * @return ApiResource<ServerTransfer>|NullResource
     */
    private function includeTransfer(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_SERVERS)) {
            return $this->null();
        }

        $transfer = $this->resource->loadMissing('transfer')->transfer;
        if ($transfer === null) {
            return $this->null();
        }

        return $this->item($transfer, ServerTransferResource::class, 'server_transfer');
    }
}
