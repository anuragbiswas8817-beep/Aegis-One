<?php

declare(strict_types=1);

namespace AegisOne\Http\Resources\Api\Application;

use Illuminate\Http\Request;
use AegisOne\Models\Egg;
use AegisOne\Models\EggVariable;

/**
 * @extends ApplicationResource<EggVariable>
 */
class EggVariableResource extends ApplicationResource
{
    public function resourceName(): string
    {
        return Egg::RESOURCE_NAME;
    }

    public function toArray(Request $request): array
    {
        return $this->resource->attributesToArray();
    }
}
