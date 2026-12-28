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
use AegisOneExtensions\MinecraftTools\Services\ServerBackup;
use AegisOneExtensions\MinecraftTools\Services\ServerFiles;
use AegisOneExtensions\MinecraftTools\Services\VersionManagerService;

final class VersionController extends ServerController
{
    public function __construct(
        private readonly VersionManagerService $versions,
        private readonly MinecraftTaskService $tasks,
    ) {}

    public function types(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => [
            'types' => $this->versions->types(),
            'hide_experimental' => (bool) app(\AegisOne\Services\Extensions\ExtensionRepository::class)
                ->settings('minecraft-tools')->get('hide_experimental', true),
            'documentation' => 'https://mcjars.com/agent-docs.md',
        ]]);
    }

    public function builds(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);
        $input = $request->validate([
            'type' => ['required', 'string', 'max:32', 'regex:/^[a-z][a-z0-9_]+$/D'],
            'minecraft_version' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]+$/D'],
            'channel' => ['sometimes', 'in:stable,snapshot,all'],
        ]);

        return $this->providerResponse(fn (): array => $this->versions->versions(
            $input['type'],
            $input['minecraft_version'] ?? null,
            $input['channel'] ?? 'stable',
        ));
    }

    public function preview(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'versions');
        $input = $request->validate([
            'type' => ['required', 'string', 'max:32'],
            'version' => ['required', 'string', 'max:128'],
            'minecraft_version' => ['nullable', 'string', 'max:64'],
            'java_image' => ['nullable', 'string', 'max:255'],
            'include_snapshots' => ['sometimes', 'boolean'],
        ]);

        return $this->providerResponse(fn (): array => $this->versions->preview(
            $server,
            $input['type'],
            $input['version'],
            $input['minecraft_version'] ?? null,
            $input['java_image'] ?? null,
            includeSnapshots: (bool) ($input['include_snapshots'] ?? false),
        ));
    }

    public function wipePreview(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'versions');

        return response()->json(['data' => [
            'server' => $server->name,
            'confirmation' => 'WIPE '.$server->name,
            'backup_required' => true,
            'warning' => 'This deletes server files while retaining the extension rollback directory. Stop the server first.',
        ]]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'versions');
        $input = $request->validate([
            'action' => ['sometimes', 'in:install,wipe,rollback'],
            'type' => ['required_if:action,install', 'nullable', 'string', 'max:32'],
            'version' => ['required_if:action,install', 'nullable', 'string', 'max:128'],
            'minecraft_version' => ['nullable', 'string', 'max:64'],
            'java_image' => ['nullable', 'string', 'max:255'],
            'include_snapshots' => ['sometimes', 'boolean'],
            'backup' => ['sometimes', 'boolean'],
            'confirmation' => ['nullable', 'string', 'max:255'],
            'path' => ['required_if:action,rollback', 'nullable', 'string', 'max:2048'],
        ]);
        $action = $input['action'] ?? 'install';
        $core = [Permissions::FileCreate->value, Permissions::FileUpdate->value, Permissions::FileArchive->value];
        if ($action === 'wipe' || $action === 'rollback') {
            $core[] = Permissions::FileDelete->value;
        }
        if ($action === 'rollback') {
            $core[] = Permissions::BackupRestore->value;
        }
        if (! empty($input['java_image'])) {
            $core[] = Permissions::StartupDockerImage->value;
        }
        $core[] = Permissions::StartupUpdate->value;
        $this->authorizeCore($request, $server, $core);

        try {
            $task = $this->versions->start($server, [...$input, 'action' => $action], $request->user());

            return response()->json(['data' => $task->toApiArray()], 202);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function backups(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'versions');
        $this->authorizeCore($request, $server, [Permissions::FileRead->value]);

        return response()->json(['data' => ServerBackup::for($server)->list()]);
    }

    public function downloadBackup(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'versions');
        $this->authorizeCore($request, $server, [Permissions::FileRead->value, Permissions::BackupDownload->value]);
        $input = $request->validate(['path' => ['required', 'string', 'max:2048']]);
        $backup = ServerBackup::for($server)->find($input['path']);

        return response()->json(['data' => ['url' => ServerFiles::for($server)->downloadUrl($backup['path'], $request->user())]]);
    }

    public function tasks(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => array_map(
            fn (MinecraftTask $task): array => $task->toApiArray(),
            $this->tasks->list($server, 'version_manager'),
        )]);
    }

    public function task(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'version_manager', 404);

        return response()->json(['data' => $model->toApiArray()]);
    }

    public function cancelTask(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server, 'versions');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value]);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'version_manager', 404);

        return response()->json(['data' => $this->tasks->cancel($server, $task, $request->user())->toApiArray()], 202);
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach (array_unique($permissions) as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This action requires additional server permissions.');
            }
        }
    }
}
