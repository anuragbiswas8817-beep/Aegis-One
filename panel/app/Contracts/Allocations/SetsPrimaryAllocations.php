<?php

declare(strict_types=1);

namespace AegisOne\Contracts\Allocations;

use AegisOne\Models\Allocation;
use AegisOne\Models\Server;

interface SetsPrimaryAllocations
{
    public function setPrimary(Server $server, Allocation $allocation): Allocation;
}
