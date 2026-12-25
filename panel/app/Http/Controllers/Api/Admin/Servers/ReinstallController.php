<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Servers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Servers\ReinstallsServers;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Servers\ServerWriteRequest;
use AegisOne\Models\Server;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Servers', 'Create, update, retrieve, and operate servers.')]
class ReinstallController extends AdminApiController
{
    /**
     * Reinstall server.
     */
    #[Endpoint('Reinstall server', 'Queues a server reinstall through Wings.')]
    #[ScribeResponse(status: 202, description: 'Server reinstall accepted.')]
    public function __invoke(ServerWriteRequest $request, ReinstallsServers $reinstall, Server $server): JsonResponse
    {
        $reinstall->reinstall($server);

        // The action logs the reinstall on the server's own feed.
        Activity::event('admin:server.reinstall')
            ->property('name', $server->name)
            ->log();

        return new JsonResponse([], Response::HTTP_ACCEPTED);
    }
}
