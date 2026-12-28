<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Server;
use Throwable;

interface AssignsAllocations
{
    /**
     * @throws DisplayException
     * @throws Throwable
     */
    public function assign(Server $server): Allocation;
}
