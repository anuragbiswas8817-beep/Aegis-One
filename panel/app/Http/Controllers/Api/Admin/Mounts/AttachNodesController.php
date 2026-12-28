<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Mounts;

use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Mounts\AttachesNodesToMounts;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Mounts\AttachNodesRequest;
use AegisOne\Http\Resources\Api\Admin\MountResource;
use AegisOne\Models\Mount;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Mounts', 'Create and manage mount definitions and their egg or node attachments.')]
class AttachNodesController extends AdminApiController
{
    /**
     * Attach nodes to mount.
     */
    #[Endpoint('Attach nodes to mount', 'Attaches one or more nodes to a mount definition without removing existing node attachments.')]
    #[QueryParam('include', 'string', 'Comma-separated relationships to include. Supports "eggs", "nodes", and "servers".', required: false, example: 'eggs,nodes', enum: ['eggs', 'nodes', 'servers', 'eggs,nodes', 'eggs,nodes,servers'])]
    #[ResponseFromResource(MountResource::class, Mount::class, description: 'Mount updated.', resourceKey: 'mount')]
    public function __invoke(AttachNodesRequest $request, AttachesNodesToMounts $attacher, Mount $mount): MountResource
    {
        $nodes = $request->nodes();

        $attacher->attach($mount, $nodes);

        Activity::event('admin:mount.attach-node')
            ->subject($mount)
            ->property('nodes', $nodes)
            ->log();

        return MountResource::make($mount);
    }
}
