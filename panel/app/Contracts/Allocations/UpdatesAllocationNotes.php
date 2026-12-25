<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Models\Allocation;

interface UpdatesAllocationNotes
{
    public function update(Allocation $allocation, ?string $notes): Allocation;
}
