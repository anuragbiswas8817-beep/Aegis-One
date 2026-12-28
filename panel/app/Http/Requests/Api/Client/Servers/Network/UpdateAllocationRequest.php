<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Client\Servers\Network;

use AegisOne\Actions\Allocations\CreateAllocations;
use AegisOne\Contracts\Http\ClientPermissionsRequest;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Client\ClientApiRequest;

class UpdateAllocationRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permissions::AllocationUpdate->value;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'notes' => [...CreateAllocations::NOTES, 'present'],
        ];
    }
}
