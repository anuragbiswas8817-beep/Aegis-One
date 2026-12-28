<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Support\ServerContextDetector;

final class ContextController extends ServerController
{
    public function __construct(private readonly ServerContextDetector $detector) {}

    public function __invoke(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => $this->detector->detect($server)]);
    }
}
