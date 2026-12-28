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
use AegisOneExtensions\MinecraftTools\Services\ModpackManagerService;

final class ModpackController extends ServerController
{
    public function __construct(
        private readonly ModpackManagerService $modpacks,
        private readonly MinecraftTaskService $tasks,
    ) {}

    public function review(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'modpacks');

        try {
            return response()->json(['data' => $this->modpacks->review($server, $this->input($request))]);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'modpacks');
        $this->authorizeCore($request, $server, [
            Permissions::FileRead->value,
            Permissions::FileCreate->value,
            Permissions::FileUpdate->value,
            Permissions::FileArchive->value,
            Permissions::FileDelete->value,
        ]);

        try {
            $task = $this->modpacks->start($server, $this->input($request), $request->user());

            return response()->json(['data' => $task->toApiArray()], 202);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function index(Request $request, Server $server): JsonResponse
    {
        return $this->tasks($request, $server);
    }

    public function tasks(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => array_map(
            fn (MinecraftTask $task): array => $task->toApiArray(),
            $this->tasks->list($server, 'modpack_manager'),
        )]);
    }

    public function task(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'modpack_manager', 404);

        return response()->json(['data' => $model->toApiArray()]);
    }

    public function cancelTask(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server, 'modpacks');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value]);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'modpack_manager', 404);

        return response()->json(['data' => $this->tasks->cancel($server, $task, $request->user())->toApiArray()], 202);
    }

    /** @return array<string,mixed> */
    private function input(Request $request): array
    {
        return $request->validate([
            'url' => ['nullable', 'string', 'max:8192'],
            'provider' => ['nullable', 'string', 'in:modrinth,curseforge'],
            'project' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'in:paper,waterfall,velocity'],
            'dependency_directory' => ['sometimes', 'in:mods,plugins'],
            'overwrite' => ['sometimes', 'boolean'],
            'overwrite_confirmation' => ['nullable', 'string', 'max:32'],
            'confirmation' => ['nullable', 'string', 'max:64'],
        ]);
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This modpack action requires additional server permissions.');
            }
        }
    }
}
