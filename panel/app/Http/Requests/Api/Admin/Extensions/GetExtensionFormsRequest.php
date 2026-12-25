<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Extensions;

use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class GetExtensionFormsRequest extends AdminApiRequest
{
    /**
     * Root administrators only: listing the forms runs every extension's field authorization.
     */
    public function permissions(): array
    {
        return [];
    }
}
