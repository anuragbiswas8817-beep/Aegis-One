<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 AegisOne
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

use App\App;
use App\Helpers\ApiResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;
use App\Controllers\Wings\WingsConfigController;
use App\Controllers\Wings\WingsHealthController;
use App\Controllers\Wings\Activity\WingsActivityController;
use App\Controllers\Wings\Backup\WingsBackupController;
use App\Controllers\Wings\Server\WingsServerInfoController;
use App\Controllers\Wings\Server\WingsServerListController;
use App\Controllers\Wings\Server\WingsServersResetController;
use App\Controllers\Wings\Server\WingsServerStatusController;
use App\Controllers\Wings\Server\WingsServerInstallController;
use App\Controllers\Wings\Server\WingsImportStatusController;
use App\Controllers\Wings\Sftp\SftpAuthController;
use App\Controllers\Wings\Transfer\WingsTransferStatusController;
use App\Controllers\Wings\AegisOneProxy\WingsAegisOneProxyController;

return function (RouteCollection $routes): void {
    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-health',
        '/api/remote/health',
        function (Request $request) {
            return (new WingsHealthController())->getHealth($request);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-config',
        '/api/remote/config',
        function (Request $request) {
            return (new WingsConfigController())->getConfig($request);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-servers',
        '/api/remote/servers',
        function (Request $request) {
            return (new WingsServerListController())->getRemoteServers($request);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-servers-reset',
        '/api/remote/servers/reset',
        function (Request $request) {
            return (new WingsServersResetController())->resetServers($request);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server',
        '/api/remote/servers/{uuid}',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsServerInfoController())->getServer($request, (string) $uuid);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-install-get',
        '/api/remote/servers/{uuid}/install',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsServerInstallController())->getServerInstall($request, (string) $uuid);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-install-post',
        '/api/remote/servers/{uuid}/install',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsServerInstallController())->postServerInstall($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-archive',
        '/api/remote/servers/{uuid}/archive',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsTransferStatusController())->archiveReceived($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-transfer',
        '/api/remote/servers/{uuid}/transfer',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsTransferStatusController())->setTransferStatus($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-transfer-success',
        '/api/remote/servers/{uuid}/transfer/success',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsTransferStatusController())->transferSuccess($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-transfer-failure',
        '/api/remote/servers/{uuid}/transfer/failure',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsTransferStatusController())->transferFailure($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-import-post',
        '/api/remote/servers/{uuid}/import',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsImportStatusController())->setImportStatus($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-import-get',
        '/api/remote/servers/{uuid}/import',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsImportStatusController())->handleGetRequest($request, (string) $uuid);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-container-status-get',
        '/api/remote/servers/{uuid}/container/status',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsServerStatusController())->getContainerStatus($request, (string) $uuid);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-server-container-status-post',
        '/api/remote/servers/{uuid}/container/status',
        function (Request $request, array $args) {
            $uuid = $args['uuid'] ?? null;
            if (!$uuid) {
                return ApiResponse::error('Missing server UUID', 'MISSING_UUID', 400);
            }

            return (new WingsServerStatusController())->updateContainerStatus($request, (string) $uuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-backup-get',
        '/api/remote/backups/{backupUuid}',
        function (Request $request, array $args) {
            $backupUuid = $args['backupUuid'] ?? null;
            if (!$backupUuid) {
                return ApiResponse::error('Missing backup UUID', 'MISSING_UUID', 400);
            }

            return (new WingsBackupController())->getBackupUploadInfo($request, (string) $backupUuid);
        },
        ['GET']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-backup-post',
        '/api/remote/backups/{backupUuid}',
        function (Request $request, array $args) {
            $backupUuid = $args['backupUuid'] ?? null;
            if (!$backupUuid) {
                return ApiResponse::error('Missing backup UUID', 'MISSING_UUID', 400);
            }

            return (new WingsBackupController())->reportBackupCompletion($request, (string) $backupUuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-backup-restore',
        '/api/remote/backups/{backupUuid}/restore',
        function (Request $request, array $args) {
            $backupUuid = $args['backupUuid'] ?? null;
            if (!$backupUuid) {
                return ApiResponse::error('Missing backup UUID', 'MISSING_UUID', 400);
            }

            return (new WingsBackupController())->reportBackupRestoration($request, (string) $backupUuid);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-activity',
        '/api/remote/activity',
        function (Request $request) {
            return (new WingsActivityController())->logActivity($request);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-sftp-auth',
        '/api/remote/sftp/auth',
        function (Request $request) {
            return (new SftpAuthController())->authenticate($request);
        },
        ['POST']
    );

    App::getInstance(true)->registerWingsRoute(
        $routes,
        'wings-remote-aegisoneproxy-topology',
        '/api/remote/aegisoneproxy/topology',
        function (Request $request) {
            return (new WingsAegisOneProxyController())->topology($request);
        },
        ['GET']
    );
};
