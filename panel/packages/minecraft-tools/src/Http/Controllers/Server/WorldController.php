<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Models\MinecraftTask;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Services\MinecraftTaskService;
use AegisOneExtensions\MinecraftTools\Services\ServerFiles;
use AegisOneExtensions\MinecraftTools\Services\WorldManagerService;

final class WorldController extends ServerController
{
    public function __construct(
        private readonly WorldManagerService $worlds,
        private readonly MinecraftTaskService $tasks,
    ) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileRead->value]);

        return response()->json(['data' => $this->worlds->list($server)]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'worlds');
        $input = $request->validate([
            'action' => ['required', 'in:create,set_active,duplicate,rename,delete,reset,upload,download'],
            'name' => ['nullable', 'string', 'max:101'],
            'new_name' => ['nullable', 'string', 'max:101'],
            'path' => ['nullable', 'string', 'max:2048'],
            'active' => ['sometimes', 'boolean'],
            'set_active' => ['sometimes', 'boolean'],
            'overwrite' => ['sometimes', 'boolean'],
            'url' => ['required_if:action,upload', 'nullable', 'string', 'max:8192'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'confirmation' => ['nullable', 'string', 'max:255'],
        ]);
        $action = $input['action'];
        $core = match ($action) {
            'create' => [Permissions::FileCreate->value, Permissions::FileUpdate->value],
            'set_active' => [Permissions::FileReadContent->value, Permissions::FileUpdate->value],
            'duplicate' => [Permissions::FileCreate->value, Permissions::FileUpdate->value, Permissions::FileArchive->value],
            'rename', 'delete', 'reset' => [Permissions::FileCreate->value, Permissions::FileUpdate->value, Permissions::FileDelete->value, Permissions::FileArchive->value],
            'upload' => [Permissions::FileCreate->value, Permissions::FileUpdate->value, Permissions::FileDelete->value, Permissions::FileArchive->value],
            'download' => [Permissions::FileRead->value, Permissions::FileArchive->value],
        };
        $this->authorizeCore($request, $server, $core);

        try {
            $task = $this->worlds->start($server, $input, $request->user());

            return response()->json(['data' => $task->toApiArray()], 202);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function tasks(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => array_map(
            fn (MinecraftTask $task): array => $this->taskData($task, $request),
            $this->tasks->list($server, 'world_manager'),
        )]);
    }

    public function task(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'world_manager', 404);

        return response()->json(['data' => $this->taskData($model, $request)]);
    }

    public function cancelTask(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server, 'worlds');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value, Permissions::FileDelete->value]);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'world_manager', 404);

        return response()->json(['data' => $this->tasks->cancel($server, $task, $request->user())->toApiArray()], 202);
    }

    private function taskData(MinecraftTask $task, Request $request): array
    {
        $data = $task->toApiArray();
        $payload = $task->payload ?? [];
        if ($task->status === MinecraftTask::COMPLETED
            && ($payload['action'] ?? null) === 'download'
            && is_string($payload['archive_path'] ?? null)
        ) {
            $this->authorizeCore($request, $task->server, [Permissions::FileReadContent->value]);
            $data['download_url'] = ServerFiles::for($task->server)->downloadUrl($payload['archive_path'], $request->user());
        }

        return $data;
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach (array_unique($permissions) as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This world action requires additional server permissions.');
            }
        }
    }
}
