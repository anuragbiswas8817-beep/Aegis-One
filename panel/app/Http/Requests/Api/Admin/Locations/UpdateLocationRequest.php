<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Locations;

use AegisOne\Actions\Locations\CreateLocation;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Location;

class UpdateLocationRequest extends StoreLocationRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminLocationsUpdate];
    }

    /**
     * Validation rules for updating a location.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateLocation::rules($this->parameter('location', Location::class));
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): Location
    {
        return $this->parameter('location', Location::class);
    }
}
