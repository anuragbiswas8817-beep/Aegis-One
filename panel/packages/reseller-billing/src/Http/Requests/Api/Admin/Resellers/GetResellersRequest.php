<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers;

final class GetResellersRequest extends ResellerRequest
{
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'nullable', 'string', 'in:active,suspended'],
            'sort' => ['sometimes', 'nullable', 'string', 'in:id,-id,name,-name,status,-status'],
        ];
    }
}
