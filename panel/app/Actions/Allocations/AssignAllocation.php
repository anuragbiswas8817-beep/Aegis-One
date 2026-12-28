<?php

declare(strict_types=1);

namespace AegisOne\Actions\Allocations;

use Illuminate\Support\Facades\DB;
use AegisOne\Contracts\Allocations\AssignsAllocations;
use AegisOne\Contracts\Allocations\AssignsAvailableAllocations;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\Allocation;
use AegisOne\Models\Server;

final readonly class AssignAllocation implements AssignsAllocations
{
    public function __construct(private AssignsAvailableAllocations $assignable) {}

    public function assign(Server $server): Allocation
    {
        return DB::transaction(function () use ($server): Allocation {
            throw_if($server->allocations()->lockForUpdate()->count() >= $server->allocation_limit, DisplayException::class, 'Cannot assign additional allocations to this server: limit has been reached.');

            return $this->assignable->assignAvailable($server);
        });
    }
}
