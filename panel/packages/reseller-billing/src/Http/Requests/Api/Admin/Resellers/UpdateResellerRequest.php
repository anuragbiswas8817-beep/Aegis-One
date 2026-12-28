<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers;

use AegisOneExtensions\ResellerBilling\Actions\Resellers\UpdateReseller;

final class UpdateResellerRequest extends ResellerRequest
{
    public function rules(): array
    {
        return UpdateReseller::rules();
    }
}
