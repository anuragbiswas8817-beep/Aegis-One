<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Nodes\Allocations;

use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;

class BulkDeleteAllocationRequest extends AdminApiRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminAllocationsDelete];
    }

    /**
     * `ids[]` is required (not legacy `sometimes`) so a malformed body 422s rather than silently 204-ing.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ];
    }
}
