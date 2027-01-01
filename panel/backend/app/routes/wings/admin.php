<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 AegisOne
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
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
use App\Permissions;
use App\Helpers\ApiResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;
use App\Controllers\Wings\WingsAdminController;

return function (RouteCollection $routes): void {
    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-index',
        '/api/wings/admin',
        function (Request $request) {
            return (new WingsAdminController())->index($request);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-utilization',
        '/api/wings/admin/node/{id}/utilization',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->utilization($request, (int) $id);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-docker-disk',
        '/api/wings/admin/node/{id}/docker/disk',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->getDockerDiskUsage($request, (int) $id);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-docker-prune',
        '/api/wings/admin/node/{id}/docker/prune',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->getDockerPrune($request, (int) $id);
        },
        Permissions::ADMIN_NODES_EDIT,
        ['DELETE']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-ips',
        '/api/wings/admin/node/{id}/ips',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->getIps($request, (int) $id);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-system',
        '/api/wings/admin/node/{id}/system',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->system($request, (int) $id);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-modules',
        '/api/wings/admin/node/{id}/modules',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }

            return (new WingsAdminController())->listModules($request, (int) $id);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-module-config-get',
        '/api/wings/admin/node/{id}/modules/{module}/config',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            $module = $args['module'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }
            if (!$module) {
                return ApiResponse::error('Missing module', 'MISSING_MODULE', 400);
            }

            return (new WingsAdminController())->getModuleConfig($request, (int) $id, (string) $module);
        },
        Permissions::ADMIN_NODES_VIEW,
        ['GET']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-module-config-put',
        '/api/wings/admin/node/{id}/modules/{module}/config',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            $module = $args['module'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }
            if (!$module) {
                return ApiResponse::error('Missing module', 'MISSING_MODULE', 400);
            }

            return (new WingsAdminController())->updateModuleConfig($request, (int) $id, (string) $module);
        },
        Permissions::ADMIN_NODES_EDIT,
        ['PUT']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-module-enable',
        '/api/wings/admin/node/{id}/modules/{module}/enable',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            $module = $args['module'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }
            if (!$module) {
                return ApiResponse::error('Missing module', 'MISSING_MODULE', 400);
            }

            return (new WingsAdminController())->enableModule($request, (int) $id, (string) $module);
        },
        Permissions::ADMIN_NODES_EDIT,
        ['POST']
    );

    App::getInstance(true)->registerAdminRoute(
        $routes,
        'wings-admin-node-module-disable',
        '/api/wings/admin/node/{id}/modules/{module}/disable',
        function (Request $request, array $args) {
            $id = $args['id'] ?? null;
            $module = $args['module'] ?? null;
            if (!$id || !is_numeric($id)) {
                return ApiResponse::error('Missing or invalid ID', 'INVALID_ID', 400);
            }
            if (!$module) {
                return ApiResponse::error('Missing module', 'MISSING_MODULE', 400);
            }

            return (new WingsAdminController())->disableModule($request, (int) $id, (string) $module);
        },
        Permissions::ADMIN_NODES_EDIT,
        ['POST']
    );
};
