<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Remote\Servers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use AegisOne\Contracts\Servers\RecordsServerInstallResults;
use AegisOne\Http\Controllers\Controller;
use AegisOne\Http\Requests\Api\Remote\InstallationDataRequest;
use AegisOne\Services\Servers\ServerInstallService;

class ServerInstallController extends Controller
{
    /**
     * Returns installation information for a server.
     */
    public function index(Request $request, ServerInstallService $install, string $uuid): JsonResponse
    {
        return new JsonResponse($install->info($request, $uuid));
    }

    /**
     * Updates the installation state of a server.
     */
    public function store(InstallationDataRequest $request, RecordsServerInstallResults $installResult, string $uuid): JsonResponse
    {
        $validated = $request->safe();

        $installResult->record($request, $uuid, $validated->boolean('successful'), $validated->boolean('reinstall'));

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }
}
