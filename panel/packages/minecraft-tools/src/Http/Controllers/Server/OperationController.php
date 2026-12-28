<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use AegisOneExtensions\MinecraftTools\Services\MinecraftOperationService;
use AegisOneExtensions\MinecraftTools\Services\OperationException;
use Illuminate\Auth\Access\AuthorizationException;

final class OperationController extends ServerController
{
    public function __construct(private readonly MinecraftOperationService $operations) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => array_map(
            fn ($operation): array => $operation->toApiArray(),
            $this->operations->list($server),
        )]);
    }

    public function show(Request $request, Server $server, int|string $operation): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => $this->operations->get($server, $operation)->toApiArray()]);
    }

    public function store(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server, 'downloads');
        $this->authorizeCore($request, $server, [Permissions::FileCreate->value, Permissions::FileUpdate->value]);
        $input = $request->validate([
            'provider' => ['required', 'string', 'in:modrinth,curseforge,spiget,hangar'],
            'project' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._~-]+$/D'],
            'version' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._~-]+$/D'],
            'file' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'in:paper,waterfall,velocity'],
            'directory' => ['required', 'string', 'in:/plugins,/mods'],
        ]);

        try {
            $operation = $this->operations->start(
                $server,
                $input['provider'],
                $input['project'],
                $input['version'],
                $input['file'] ?? null,
                $input['platform'] ?? null,
                $input['directory'],
                $request->user(),
            );

            return response()->json(['data' => $operation->toApiArray()], 202);
        } catch (ProviderException|OperationException|InvalidArgumentException $exception) {
            $status = $exception instanceof ProviderException || $exception instanceof OperationException
                ? $exception->statusCode
                : 422;

            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $status);
        }
    }

    public function destroy(Request $request, Server $server, int|string $operation): JsonResponse
    {
        $this->authorize($request, $server, 'downloads');
        $this->authorizeCore($request, $server, [Permissions::FileUpdate->value]);

        try {
            return response()->json(['data' => $this->operations->cancel($server, $operation, $request->user())->toApiArray()], 202);
        } catch (OperationException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        }
    }

    /** @param list<string> $permissions */
    private function authorizeCore(Request $request, Server $server, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->can($permission, $server)) {
                throw new AuthorizationException('This action requires additional file permissions.');
            }
        }
    }
}
