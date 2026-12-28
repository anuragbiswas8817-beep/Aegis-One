<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers;

use AegisOneExtensions\ResellerBilling\Actions\Resellers\CreateReseller;

final class StoreResellerRequest extends ResellerRequest
{
    public function rules(): array
    {
        return CreateReseller::rules();
    }
}
