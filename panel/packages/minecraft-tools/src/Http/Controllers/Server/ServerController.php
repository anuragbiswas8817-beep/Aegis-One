<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Provider\ProviderException;
use Illuminate\Auth\Access\AuthorizationException;

abstract class ServerController
{
    protected function authorize(Request $request, Server $server, string $permission = 'view'): void
    {
        if (! $request->user()?->can('ext.minecraft-tools.'.$permission, $server)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
        if (! $server->hasTag('minecraft')) {
            throw new AuthorizationException('Minecraft Tools is only available for eggs tagged minecraft.');
        }
    }

    /** @param callable(): array<string, mixed> $callback */
    protected function providerResponse(callable $callback): JsonResponse
    {
        try {
            return response()->json(['data' => $callback()]);
        } catch (ProviderException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['errors' => [['detail' => $exception->getMessage()]]], 422);
        }
    }
}
