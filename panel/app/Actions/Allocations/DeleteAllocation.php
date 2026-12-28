<?php

declare(strict_types=1);

namespace AegisOne\Actions\Allocations;

use AegisOne\Contracts\Allocations\DeletesAllocations;
use AegisOne\Exceptions\Service\Allocation\ServerUsingAllocationException;
use AegisOne\Models\Allocation;

final class DeleteAllocation implements DeletesAllocations
{
    public function delete(Allocation $allocation): void
    {
        if ($allocation->server_id !== null) {
            throw new ServerUsingAllocationException(trans('exceptions.allocations.server_using'));
        }

        $allocation->delete();
    }
}
