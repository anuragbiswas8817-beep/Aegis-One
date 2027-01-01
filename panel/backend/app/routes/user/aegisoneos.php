<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

use App\App;
use RateLimit\Rate;
use App\Helpers\ApiResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;
use App\Controllers\User\AegisOneOs\AegisOneOsController;

return function (RouteCollection $routes): void {
    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-state-get',
        '/api/user/aegisoneos/state',
        function (Request $request) {
            return (new AegisOneOsController())->getState($request);
        },
        ['GET'],
        Rate::perMinute(60), // Default: Admin can override in ratelimit.json
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-state-save',
        '/api/user/aegisoneos/state',
        function (Request $request) {
            return (new AegisOneOsController())->saveState($request);
        },
        ['PUT'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-state-reset',
        '/api/user/aegisoneos/state',
        function (Request $request) {
            return (new AegisOneOsController())->resetState($request);
        },
        ['DELETE'],
        Rate::perMinute(10),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-session-acquire',
        '/api/user/aegisoneos/session/acquire',
        function (Request $request) {
            return (new AegisOneOsController())->acquireSession($request);
        },
        ['POST'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-session-heartbeat',
        '/api/user/aegisoneos/session/heartbeat',
        function (Request $request) {
            return (new AegisOneOsController())->heartbeatSession($request);
        },
        ['POST'],
        Rate::perMinute(120),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-session-release',
        '/api/user/aegisoneos/session/release',
        function (Request $request) {
            return (new AegisOneOsController())->releaseSession($request);
        },
        ['POST'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-notes-list',
        '/api/user/aegisoneos/notes',
        function (Request $request) {
            return (new AegisOneOsController())->listNotes($request);
        },
        ['GET'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-notes-create',
        '/api/user/aegisoneos/notes',
        function (Request $request) {
            return (new AegisOneOsController())->createNote($request);
        },
        ['POST'],
        Rate::perMinute(30),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-notes-update',
        '/api/user/aegisoneos/notes/{id}',
        function (Request $request, array $args) {
            $id = (int) ($args['id'] ?? 0);
            if ($id <= 0) {
                return ApiResponse::error('Missing or invalid note ID', 'INVALID_NOTE_ID', 400);
            }

            return (new AegisOneOsController())->updateNote($request, $id);
        },
        ['PUT'],
        Rate::perMinute(120),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-wallpaper-upload',
        '/api/user/aegisoneos/wallpaper',
        function (Request $request) {
            return (new AegisOneOsController())->uploadWallpaper($request);
        },
        ['POST'],
        Rate::perMinute(10),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-notes-delete',
        '/api/user/aegisoneos/notes/{id}',
        function (Request $request, array $args) {
            $id = (int) ($args['id'] ?? 0);
            if ($id <= 0) {
                return ApiResponse::error('Missing or invalid note ID', 'INVALID_NOTE_ID', 400);
            }

            return (new AegisOneOsController())->deleteNote($request, $id);
        },
        ['DELETE'],
        Rate::perMinute(30),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-trash-list',
        '/api/user/aegisoneos/trash',
        function (Request $request) {
            return (new AegisOneOsController())->listTrash($request);
        },
        ['GET'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-trash-register',
        '/api/user/aegisoneos/trash',
        function (Request $request) {
            return (new AegisOneOsController())->registerTrash($request);
        },
        ['POST'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );

    App::getInstance(true)->registerAuthRoute(
        $routes,
        'user-aegisoneos-trash-forget',
        '/api/user/aegisoneos/trash/forget',
        function (Request $request) {
            return (new AegisOneOsController())->forgetTrash($request);
        },
        ['POST'],
        Rate::perMinute(60),
        'user-aegisoneos'
    );
};
