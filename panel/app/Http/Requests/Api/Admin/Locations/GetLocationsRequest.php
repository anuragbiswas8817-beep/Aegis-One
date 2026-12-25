<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Locations;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetLocationsRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminLocationsRead];
    }
}
