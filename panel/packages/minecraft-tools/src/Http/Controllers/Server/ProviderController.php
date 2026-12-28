<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools\Http\Controllers\Server;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use AegisOne\Models\Server;
use AegisOneExtensions\MinecraftTools\Provider\ProviderManager;
use AegisOneExtensions\MinecraftTools\Provider\ProviderProject;
use AegisOneExtensions\MinecraftTools\Provider\ProviderVersion;

final class ProviderController extends ServerController
{
    public function __construct(private readonly ProviderManager $providers) {}

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->authorize($request, $server);

        return response()->json(['data' => $this->providers->all()]);
    }

    public function search(Request $request, Server $server, string $provider): JsonResponse
    {
        $this->authorize($request, $server);
        $input = $this->filters($request);

        return $this->providerResponse(function () use ($provider, $input): array {
            $result = $this->providers->get($provider)->search(
                $input['query'],
                $input['game_version'],
                $input['loader'],
                $input['page'],
            );
            $result['items'] = array_map(fn (ProviderProject $project): array => $project->toArray(), $result['items']);

            return $result;
        });
    }

    public function versions(Request $request, Server $server, string $provider, string $project): JsonResponse
    {
        $this->authorize($request, $server);
        $input = $this->filters($request);

        return $this->providerResponse(function () use ($provider, $project, $input): array {
            $result = $this->providers->get($provider)->versions(
                $project,
                $input['game_version'],
                $input['loader'],
                $input['platform'],
                $input['page'],
            );
            $result['project'] = $result['project']->toArray();
            $result['items'] = array_map(fn (ProviderVersion $version): array => $version->toArray(), $result['items']);

            return $result;
        });
    }

    public function version(Request $request, Server $server, string $provider, string $project, string $version): JsonResponse
    {
        $this->authorize($request, $server);
        $platform = $request->validate(['platform' => ['nullable', 'string', 'in:paper,waterfall,velocity']])['platform'] ?? null;

        return $this->providerResponse(function () use ($provider, $project, $version, $platform): array {
            $model = $this->providers->get($provider)->version($project, $version, $platform);

            return ['project' => $model->project->toArray(), 'version' => $model->toArray()];
        });
    }

    /** @return array{query: string, game_version: ?string, loader: ?string, platform: ?string, page: int} */
    private function filters(Request $request): array
    {
        $input = $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'game_version' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/D'],
            'loader' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'platform' => ['nullable', 'string', 'in:paper,waterfall,velocity'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return [
            'query' => (string) ($input['query'] ?? ''),
            'game_version' => $input['game_version'] ?? null,
            'loader' => $input['loader'] ?? null,
            'platform' => $input['platform'] ?? null,
            'page' => (int) ($input['page'] ?? 1),
        ];
    }
}
