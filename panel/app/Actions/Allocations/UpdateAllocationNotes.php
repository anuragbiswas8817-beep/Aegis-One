<?php

declare(strict_types=1);

namespace AegisOne\Actions\Allocations;

use AegisOne\Contracts\Allocations\UpdatesAllocationNotes;
use AegisOne\Facades\Activity;
use AegisOne\Models\Allocation;

final class UpdateAllocationNotes implements UpdatesAllocationNotes
{
    public function update(Allocation $allocation, ?string $notes): Allocation
    {
        $original = $allocation->notes;
        $allocation->forceFill(['notes' => $notes])->save();

        if ($original !== $notes) {
            Activity::event('server:allocation.notes')
                ->subject($allocation->server, $allocation)
                ->property(['allocation' => $allocation->toString(), 'old' => $original, 'new' => $notes])
                ->log();
        }

        return $allocation;
    }
}
