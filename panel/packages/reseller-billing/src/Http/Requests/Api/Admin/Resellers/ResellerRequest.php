<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers;

use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

abstract class ResellerRequest extends AdminApiRequest
{
    /** The extension admin route already uses root-admin middleware; keep the request
     * authorization explicit as well so direct action tests cannot bypass it. */
    public function permissions(): array
    {
        return [];
    }
}
