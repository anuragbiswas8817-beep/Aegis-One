<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Nodes;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Allocations\DeletesAllocations;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Nodes\Allocations\BlockDeleteAllocationRequest;
use AegisOne\Models\Allocation;
use AegisOne\Models\Node;
use Throwable;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Node Allocations', 'Create, update, retrieve, and delete node allocations.')]
class DeleteAllocationBlockController extends AdminApiController
{
    /**
     * Delete unassigned allocations for IP block.
     *
     * @throws Throwable
     */
    #[Endpoint('Delete node allocation IP block', 'Deletes every unassigned allocation for an IP address on a node.')]
    #[ScribeResponse(status: 204, description: 'Unassigned allocations for the IP were deleted.')]
    public function __invoke(BlockDeleteAllocationRequest $request, DeletesAllocations $deleter, Node $node): Response
    {
        $ip = $request->string('ip')->toString();

        // Delete through the action so extension wrappers see each allocation, while
        // the transaction keeps the block delete all-or-nothing like the bulk query was.
        DB::transaction(function () use ($deleter, $node, $ip): void {
            $node->allocations()->unassigned()->where('ip', $ip)->lockForUpdate()->get()
                ->each(fn (Allocation $allocation) => $deleter->delete($allocation));
        });

        Activity::event('admin:node-allocation.delete-block')
            ->subject($node)
            ->property('address', $ip)
            ->log();

        return $this->returnNoContent();
    }
}
