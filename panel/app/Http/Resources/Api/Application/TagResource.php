<?php

declare(strict_types=1);

namespace AegisOne\Http\Resources\Api\Application;

use Illuminate\Http\Request;
use AegisOne\Extensions\Scribe\Attributes\ResponseField;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Http\Resources\Api\Includes\IncludedResource;
use AegisOne\Http\Resources\Api\NullResource;
use AegisOne\Models\Egg;
use AegisOne\Models\Node;
use AegisOne\Models\Tag;
use AegisOne\Services\Acl\Api\AdminAcl;

/**
 * @extends ApplicationResource<Tag>
 */
#[ResponseField('color', nullable: true)]
#[ResponseField('legacy_nest_id', 'integer', example: 1, nullable: true)]
class TagResource extends ApplicationResource
{
    protected array $includeRelations = [
        'eggs' => ['relation' => 'eggs', 'resource' => EggResource::class, 'ability' => AdminAcl::RESOURCE_EGGS],
        'nodes' => ['relation' => 'nodes', 'resource' => NodeResource::class, 'ability' => AdminAcl::RESOURCE_NODES],
    ];

    protected array $availableIncludes = ['eggs', 'nodes'];

    public function resourceName(): string
    {
        return Tag::RESOURCE_NAME;
    }

    /**
     * Built-in game tags report the name and colour that the Panel assigns them.
     */
    public function toArray(Request $request): array
    {
        $tag = $this->resource;

        return [
            'id' => $tag->id,
            'name' => $tag->effectiveName(),
            'slug' => $tag->slug,
            'color' => $tag->effectiveColor(),
            'is_predefined' => $tag->isPredefined(),
            'legacy_nest_id' => $tag->legacy_nest_id,
            'relationships' => [],
            $tag->getCreatedAtColumn() => $this->formatTimestamp($tag->created_at),
            $tag->getUpdatedAtColumn() => $this->formatTimestamp($tag->updated_at),
        ];
    }

    protected function resolveInclude(string $include): ?IncludedResource
    {
        return match ($include) {
            'eggs' => $this->includeEggs(),
            'nodes' => $this->includeNodes(),
            default => parent::resolveInclude($include),
        };
    }

    private function includeEggs(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_EGGS)) {
            return $this->null();
        }

        return $this->items($this->resource->loadMissing('eggs')->eggs, EggResource::class, Egg::RESOURCE_NAME);
    }

    private function includeNodes(): ApiResourceCollection|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_NODES)) {
            return $this->null();
        }

        return $this->items($this->resource->loadMissing('nodes')->nodes, NodeResource::class, Node::RESOURCE_NAME);
    }
}
