<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Exceptions\Service\Allocation\ServerUsingAllocationException;
use AegisOne\Models\Allocation;

interface DeletesAllocations
{
    /**
     * An allocation a server is using is not deleted.
     *
     * @throws ServerUsingAllocationException
     */
    public function delete(Allocation $allocation): void;
}
