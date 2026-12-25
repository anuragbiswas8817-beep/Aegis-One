<?php

declare(strict_types=1);

namespace AegisOne\Http\Resources\Api;

use Illuminate\Http\Request;
use AegisOne\Http\Resources\Api\Includes\IncludedResource;
use AegisOne\Http\Resources\Api\Includes\IncludeScope;

final class NullResource implements IncludedResource
{
    public function resolveIncluded(IncludeScope $scope, Request $request): static
    {
        return $this;
    }

    /**
     * @return array{object: 'null_resource', attributes: null}
     */
    public function jsonSerialize(): array
    {
        return ['object' => 'null_resource', 'attributes' => null];
    }
}
