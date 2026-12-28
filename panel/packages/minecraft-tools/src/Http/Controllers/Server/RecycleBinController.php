<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Services\RecycleBinService;

final class RecycleBinController extends ServerController
{
    public function __construct(private readonly RecycleBinService $recycleBin) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileRead->value]);

        return response()->json(['data' => $this->recycleBin->list($server)]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'recycle');
        $this->authorizeCore($request, $server, [Permissions::FileRead->value, Permissions::FileCreate->value, Permissions::FileUpdate->value]);
        $input = $request->validate(['path' => ['required', 'string', 'max:2048']]);

        try {
            return response()->json(['data' => $this->recycleBin->trash($server, $input['path'], $request->user())], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function restore(Request $request, Server $server, string $id): JsonResponse
    {
        $this->authorize($request, $server, 'recycle');
        $this->authorizeCore($request, $server, [Permissions::FileCreate->value, Permissions::FileUpdate->value]);

        try {
            return response()->json(['data' => $this->recycleBin->restore($server, $id, $request->user())]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function destroy(Request $request, Server $server, string $id): JsonResponse
    {
        $this->authorize($request, $server, 'recycle');
        $this->authorizeCore($request, $server, [Permissions::FileDelete->value, Permissions::FileUpdate->value]);
        $input = $request->validate(['confirmation' => ['required', 'string', 'max:64']]);

        try {
            $this->recycleBin->delete($server, $id, $input['confirmation'], $request->user());

            return response()->json(['data' => ['id' => $id, 'deleted' => true]]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function download(Request $request, Server $server, string $id): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileReadContent->value]);

        try {
            return response()->json(['data' => $this->recycleBin->download($server, $id, $request->user())]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This recycle-bin action requires additional server permissions.');
            }
        }
    }
}
