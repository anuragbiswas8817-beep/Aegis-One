<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Services\DriveBackupService;
use Symfony\Component\HttpFoundation\Response;

final class DriveBackupController extends ServerController
{
    public function __construct(private readonly DriveBackupService $drive) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => ['configured' => $this->drive->configured(), 'backups' => $this->drive->list($server)]]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'drive');
        $this->authorizeCore($request, $server, [
            Permissions::FileRead->value, Permissions::FileCreate->value,
            Permissions::FileUpdate->value, Permissions::FileArchive->value,
            Permissions::BackupCreate->value,
        ]);
        $input = $request->validate(['name' => ['nullable', 'string', 'max:255']]);

        try {
            return response()->json(['data' => $this->drive->start($server, $input, $request->user())->toApiArray()], 202);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function show(Request $request, Server $server, int|string $backup): JsonResponse
    {
        $this->authorize($request, $server);

        try {
            return response()->json(['data' => $this->drive->get($server, $backup)->toApiArray()]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 404);
        }
    }

    public function download(Request $request, Server $server, int|string $backup): Response
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileReadContent->value, Permissions::BackupDownload->value]);

        try {
            return $this->drive->download($server, $backup, $request->user());
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function restore(Request $request, Server $server, int|string $backup): JsonResponse
    {
        $this->authorize($request, $server, 'drive');
        $this->authorizeCore($request, $server, [
            Permissions::FileRead->value, Permissions::FileCreate->value,
            Permissions::FileUpdate->value, Permissions::FileDelete->value,
            Permissions::FileArchive->value, Permissions::BackupRestore->value,
        ]);
        $input = $request->validate(['confirmation' => ['required', 'string', 'max:255']]);

        try {
            return response()->json(['data' => $this->drive->restore($server, $backup, $input['confirmation'], $request->user())]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function destroy(Request $request, Server $server, int|string $backup): JsonResponse
    {
        $this->authorize($request, $server, 'drive');
        $this->authorizeCore($request, $server, [Permissions::FileDelete->value, Permissions::FileUpdate->value, Permissions::BackupDelete->value]);
        $input = $request->validate(['confirmation' => ['required', 'string', 'max:255']]);

        try {
            $this->drive->delete($server, $backup, $input['confirmation'], $request->user());

            return response()->json(['data' => ['deleted' => true]]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This Drive backup action requires additional server permissions.');
            }
        }
    }
}
