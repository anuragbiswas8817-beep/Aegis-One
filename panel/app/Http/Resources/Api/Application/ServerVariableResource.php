<?php

declare(strict_types=1);

namespace AegisOne\Http\Resources\Api\Application;

use Illuminate\Http\Request;
use AegisOne\Http\Resources\Api\ApiResource;
use AegisOne\Http\Resources\Api\Includes\IncludedResource;
use AegisOne\Http\Resources\Api\NullResource;
use AegisOne\Models\EggVariable;
use AegisOne\Models\ServerVariable;
use AegisOne\Services\Acl\Api\AdminAcl;

/**
 * @extends ApplicationResource<EggVariable>
 */
class ServerVariableResource extends ApplicationResource
{
    protected array $availableIncludes = ['parent'];

    public function resourceName(): string
    {
        return ServerVariable::RESOURCE_NAME;
    }

    public function toArray(Request $request): array
    {
        return $this->resource->attributesToArray();
    }

    protected function resolveInclude(string $include): ?IncludedResource
    {
        return match ($include) {
            'parent' => $this->includeParent(),
            default => parent::resolveInclude($include),
        };
    }

    /**
     * @return ApiResource<EggVariable>|NullResource
     */
    private function includeParent(): ApiResource|NullResource
    {
        if (! $this->authorize(AdminAcl::RESOURCE_EGGS)) {
            return $this->null();
        }

        return $this->item($this->resource, EggVariableResource::class, 'variable');
    }
}
