<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Models\Allocation;

interface UpdatesAllocations
{
    public function update(Allocation $allocation, ?string $alias): Allocation;
}
