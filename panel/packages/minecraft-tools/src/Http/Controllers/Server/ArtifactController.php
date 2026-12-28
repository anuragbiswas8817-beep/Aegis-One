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
use AegisOneExtensions\MinecraftTools\Services\ArtifactManagerService;
use AegisOneExtensions\MinecraftTools\Services\MinecraftOperationService;
use AegisOneExtensions\MinecraftTools\Services\MinecraftTaskService;
use AegisOneExtensions\MinecraftTools\Services\OperationException;

final class ArtifactController extends ServerController
{
    public function __construct(
        private readonly ArtifactManagerService $artifacts,
        private readonly MinecraftOperationService $operations,
        private readonly MinecraftTaskService $tasks,
    ) {}

    public function index(Request $request, Server $server, string $kind): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileRead->value]);

        return response()->json(['data' => $this->artifacts->list($server, $kind)]);
    }

    public function storeDownload(Request $request, Server $server, string $kind): JsonResponse
    {
        $this->authorize($request, $server, 'downloads');
        $this->authorizeCore($request, $server, [Permissions::FileCreate->value, Permissions::FileUpdate->value]);
        $input = $this->downloadInput($request);

        try {
            $operation = $this->operations->start(
                $server,
                $input['provider'],
                $input['project'],
                $input['version'],
                $input['file'] ?? null,
                $input['platform'] ?? null,
                $this->directory($kind),
                $request->user(),
            );

            return response()->json(['data' => $operation->toApiArray()], 202);
        } catch (ProviderException|OperationException|InvalidArgumentException $exception) {
            $status = $exception instanceof ProviderException || $exception instanceof OperationException ? $exception->statusCode : 422;

            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $status);
        }
    }

    public function action(Request $request, Server $server, string $kind): JsonResponse
    {
        $this->authorize($request, $server, 'downloads');
        $input = $request->validate([
            'action' => ['required', 'in:enable,disable,delete'],
            'file' => ['required', 'string', 'max:255'],
            'confirmation' => ['nullable', 'string', 'max:255'],
        ]);
        $core = [Permissions::FileRead->value, Permissions::FileUpdate->value];
        if ($input['action'] === 'delete') {
            $core[] = Permissions::FileDelete->value;
            $core[] = Permissions::FileArchive->value;
        }
        $this->authorizeCore($request, $server, $core);

        try {
            $task = $this->artifacts->start($server, $kind, $input, $request->user());

            return response()->json(['data' => $task->toApiArray()], 202);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function tasks(Request $request, Server $server, string $kind): JsonResponse
    {
        $this->authorize($request, $server);

        $tasks = array_values(array_filter(
            $this->tasks->list($server, 'artifact_manager'),
            fn (MinecraftTask $task): bool => ($task->payload['kind'] ?? null) === $kind,
        ));

        return response()->json(['data' => array_map(
            fn (MinecraftTask $task): array => $task->toApiArray(),
            $tasks,
        )]);
    }

    public function task(Request $request, Server $server, string $kind, int|string $task): JsonResponse
    {
        $this->authorize($request, $server);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'artifact_manager' && ($model->payload['kind'] ?? null) === $kind, 404);

        return response()->json(['data' => $model->toApiArray()]);
    }

    public function cancelTask(Request $request, Server $server, string $kind, int|string $task): JsonResponse
    {
        $this->authorize($request, $server, 'downloads');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value]);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'artifact_manager' && ($model->payload['kind'] ?? null) === $kind, 404);

        return response()->json(['data' => $this->tasks->cancel($server, $task, $request->user())->toApiArray()], 202);
    }

    /** @return array<string,mixed> */
    private function downloadInput(Request $request): array
    {
        return $request->validate([
            'provider' => ['required', 'string', 'in:modrinth,curseforge,spiget,hangar'],
            'project' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._~-]+$/D'],
            'version' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._~-]+$/D'],
            'file' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'in:paper,waterfall,velocity'],
        ]);
    }

    private function directory(string $kind): string
    {
        return match ($kind) {
            'plugins' => '/plugins',
            'mods' => '/mods',
            default => abort(404),
        };
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach (array_unique($permissions) as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This artifact action requires additional server permissions.');
            }
        }
    }
}
