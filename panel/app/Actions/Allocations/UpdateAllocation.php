<?php

declare(strict_types=1);

namespace AegisOne\Actions\Allocations;

use AegisOne\Contracts\Allocations\UpdatesAllocations;
use AegisOne\Models\Allocation;

final class UpdateAllocation implements UpdatesAllocations
{
    public function update(Allocation $allocation, ?string $alias): Allocation
    {
        $allocation->forceFill([
            'ip_alias' => empty($alias) ? null : $alias,
        ])->saveOrFail();

        return $allocation;
    }
}
