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
use AegisOneExtensions\MinecraftTools\Services\PlayerManagerService;

final class PlayerController extends ServerController
{
    public function __construct(
        private readonly PlayerManagerService $players,
        private readonly MinecraftTaskService $tasks,
    ) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileRead->value]);

        return response()->json(['data' => $this->players->list($server)]);
    }

    public function refresh(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'players');
        $this->authorizeCore($request, $server, [Permissions::ControlConsole->value]);

        return response()->json(['data' => $this->players->refreshOnline($server, $request->user())]);
    }

    public function show(Request $request, Server $server, string $player): JsonResponse
    {
        $this->authorize($request, $server);
        $this->authorizeCore($request, $server, [Permissions::FileReadContent->value]);

        return $this->playerResponse(fn (): array => $this->players->view($server, $player));
    }

    public function skin(Request $request, Server $server, string $player): JsonResponse
    {
        $this->authorize($request, $server);

        return $this->playerResponse(fn (): array => $this->players->skin($player));
    }

    public function command(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'players');
        $this->authorizeCore($request, $server, [Permissions::ControlConsole->value]);
        $input = $request->validate([
            'action' => ['required', 'in:list,op,deop,whitelist,unwhitelist,kick,ban,unban,ban_ip,unban_ip,message,teleport,gamemode,kill,effects'],
            'target' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:500'],
            'destination' => ['nullable', 'string', 'max:256'],
            'mode' => ['nullable', 'string', 'max:32'],
            'effect' => ['nullable', 'string', 'max:64'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'amplifier' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        return $this->playerResponse(fn (): array => $this->players->command($server, $input, $request->user()));
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'players');
        $input = $request->validate([
            'action' => ['required', 'in:op,deop,whitelist,unwhitelist,ban,unban,ban_ip,unban_ip,give,remove,move,edit,stats,advancements,wipe'],
            'player' => ['nullable', 'string', 'max:64'],
            'target' => ['nullable', 'string', 'max:64'],
            'ip' => ['nullable', 'string', 'max:64'],
            'container' => ['nullable', 'in:inventory,ender_chest'],
            'to_container' => ['nullable', 'in:inventory,ender_chest'],
            'slot' => ['nullable', 'integer', 'min:0', 'max:255'],
            'from_slot' => ['nullable', 'integer', 'min:0', 'max:255'],
            'to_slot' => ['nullable', 'integer', 'min:0', 'max:255'],
            'item' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
            'stats' => ['nullable', 'array'],
            'advancements' => ['nullable', 'array'],
            'reason' => ['nullable', 'string', 'max:500'],
            'confirmation' => ['nullable', 'string', 'max:255'],
        ]);
        $this->authorizeCore($request, $server, [
            Permissions::FileReadContent->value,
            Permissions::FileCreate->value,
            Permissions::FileUpdate->value,
            Permissions::FileDelete->value,
            Permissions::FileArchive->value,
        ]);

        try {
            $task = $this->players->start($server, $input, $request->user());

            return response()->json(['data' => $task->toApiArray()], 202);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    public function tasks(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => array_map(
            fn (MinecraftTask $task): array => $task->toApiArray(),
            $this->tasks->list($server, 'player_manager'),
        )]);
    }

    public function task(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'player_manager', 404);

        return response()->json(['data' => $model->toApiArray()]);
    }

    public function cancelTask(Request $request, Server $server, int|string $task): JsonResponse
    {
        $this->authorize($request, $server, 'players');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value]);
        $model = $this->tasks->get($server, $task);
        abort_unless($model->type === 'player_manager', 404);

        return response()->json(['data' => $this->tasks->cancel($server, $task, $request->user())->toApiArray()], 202);
    }

    /** @param callable(): array<string, mixed> $callback */
    private function playerResponse(callable $callback): JsonResponse
    {
        try {
            return response()->json(['data' => $callback()]);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach (array_unique($permissions) as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This player action requires additional server permissions.');
            }
        }
    }
}
