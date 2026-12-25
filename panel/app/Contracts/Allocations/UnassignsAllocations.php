<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Server;

interface UnassignsAllocations
{
    /**
     * @throws DisplayException
     */
    public function unassign(Server $server, Allocation $allocation): Allocation;
}
