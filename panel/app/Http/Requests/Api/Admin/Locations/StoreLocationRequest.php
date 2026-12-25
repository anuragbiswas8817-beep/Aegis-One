<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Locations;

use Illuminate\Database\Eloquent\Model;
use AegisOne\Actions\Locations\CreateLocation;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;
use AegisOne\Http\Requests\Concerns\ValidatesExtensionFields;
use AegisOne\Models\Location;

class StoreLocationRequest extends AdminApiRequest
{
    use ValidatesExtensionFields;

    public function permissions(): array
    {
        return [Permissions::AdminLocationsCreate];
    }

    /**
     * Validation rules for creating a location.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateLocation::rules();
    }

    /** Rename fields to be more clear in error messages. */
    public function attributes(): array
    {
        return [
            'short' => 'Location Identifier',
            'long' => 'Location Description',
        ];
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): Model|string
    {
        return Location::class;
    }
}
