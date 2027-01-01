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
use App\Permissions;
use App\Helpers\ApiResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;
use App\Controllers\Admin\AegisOneZeroTrustController;

return function (RouteCollection $routes): void {
    // Get configuration
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-config',
        '/api/admin/aegisonezerotrust/config',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->getConfig($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_CONFIGURE,
    );

    // Update configuration
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-config-update',
        '/api/admin/aegisonezerotrust/config',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->updateConfig($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_CONFIGURE,
        ['PUT'],
    );

    // Scan a single server
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-scan',
        '/api/admin/aegisonezerotrust/scan',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->scanServer($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_SCAN,
        ['POST'],
    );

    // Scan multiple servers (batch)
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-scan-batch',
        '/api/admin/aegisonezerotrust/scan/batch',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->scanBatch($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_SCAN,
        ['POST'],
    );

    // Get cron execution logs
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-logs',
        '/api/admin/aegisonezerotrust/logs',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->getCronLogs($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_VIEW,
    );

    // Get detailed cron execution log
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-logs-details',
        '/api/admin/aegisonezerotrust/logs/{executionId}',
        function (Request $request, array $args) {
            $executionId = $args['executionId'] ?? null;
            if (!$executionId || !is_string($executionId)) {
                return ApiResponse::error('Missing or invalid execution ID', 'INVALID_EXECUTION_ID', 400);
            }

            return (new AegisOneZeroTrustController())->getCronLogDetails($request, $executionId);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_VIEW,
    );

    // Get suspicious file hashes
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes',
        '/api/admin/aegisonezerotrust/hashes',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->getHashes($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_VIEW,
    );

    // Get hash statistics
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-stats',
        '/api/admin/aegisonezerotrust/hashes/stats',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->getHashStats($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_VIEW,
    );

    // Check hashes against database
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-check',
        '/api/admin/aegisonezerotrust/hashes/check',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->checkHashes($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_VIEW,
        ['POST'],
    );

    // Add hash manually
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-add',
        '/api/admin/aegisonezerotrust/hashes',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->addHash($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['POST'],
    );

    // Confirm hash as malicious
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-confirm',
        '/api/admin/aegisonezerotrust/hashes/{hash}/confirm',
        function (Request $request, array $args) {
            $hash = $args['hash'] ?? null;
            if (!$hash || !is_string($hash)) {
                return ApiResponse::error('Missing or invalid hash', 'INVALID_HASH', 400);
            }

            return (new AegisOneZeroTrustController())->confirmHash($request, $hash);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['PUT'],
    );

    // Bulk confirm hashes
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-bulk-confirm',
        '/api/admin/aegisonezerotrust/hashes/bulk/confirm',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->bulkConfirmHashes($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['POST'],
    );

    // Bulk delete hashes
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-bulk-delete',
        '/api/admin/aegisonezerotrust/hashes/bulk/delete',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->bulkDeleteHashes($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['POST'],
    );

    // Import hashes from MalwareBazaar
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-import-malwarebazaar',
        '/api/admin/aegisonezerotrust/hashes/import/malwarebazaar',
        function (Request $request) {
            return (new AegisOneZeroTrustController())->importMalwareBazaarHashes($request);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['POST'],
    );

    // Delete hash
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'admin-aegisonezerotrust-hashes-delete',
        '/api/admin/aegisonezerotrust/hashes/{hash}',
        function (Request $request, array $args) {
            $hash = $args['hash'] ?? null;
            if (!$hash || !is_string($hash)) {
                return ApiResponse::error('Missing or invalid hash', 'INVALID_HASH', 400);
            }

            return (new AegisOneZeroTrustController())->deleteHash($request, $hash);
        },
        Permissions::ADMIN_AEGISONEZEROTRUST_MANAGE,
        ['DELETE'],
    );
};
