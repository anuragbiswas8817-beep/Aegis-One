<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Server;

interface AssignsAvailableAllocations
{
    /** @throws DisplayException */
    public function assignAvailable(Server $server): Allocation;
}
