<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers;

final class SuspendResellerRequest extends ResellerRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
