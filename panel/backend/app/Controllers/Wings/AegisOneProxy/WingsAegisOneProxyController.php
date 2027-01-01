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

namespace App\Controllers\Wings\AegisOneProxy;

use App\Chat\NodeMeshKey;
use App\Helpers\ApiResponse;
use OpenApi\Attributes as OA;
use App\Services\AegisOneProxy\Ipam;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AegisOneProxy\AegisOneProxyService;

/**
 * GET /api/remote/aegisoneproxy/topology: a node's AegisOneProxy agent pulls the topology, so a
 * node that missed a push catches up by itself. The agent authenticates with the node's Wings
 * token and sends its WireGuard public key, which is how a new node joins the mesh.
 */
class WingsAegisOneProxyController
{
    #[OA\Get(path: '/api/remote/aegisoneproxy/topology', summary: 'Topology for a AegisOneProxy agent', tags: ['Wings - AegisOneProxy'], responses: [new OA\Response(response: 200, description: 'Topology'), new OA\Response(response: 304, description: 'Not modified')])]
    public function topology(Request $request): Response
    {
        $node = $request->attributes->get('wings_node');
        if (!is_array($node)) {
            return ApiResponse::error('Invalid Wings authentication', 'INVALID_WINGS_AUTH', 403);
        }
        $nodeId = (int) $node['id'];
        $asked = trim((string) $request->query->get('node', ''));
        if ($asked !== '' && $asked !== (string) $node['uuid']) {
            return ApiResponse::error('node_id in the agent configuration must be ' . $node['uuid'], 'AEGISONEPROXY_NODE_MISMATCH', 400);
        }
        $key = NodeMeshKey::getByNodeId($nodeId);
        if ($key === null || !$key['enabled']) {
            return ApiResponse::error('AegisOneProxy is not enabled for this node', 'AEGISONEPROXY_DISABLED', 404);
        }

        $update = ['last_seen_at' => gmdate('Y-m-d H:i:s')];
        $publicKey = trim((string) $request->headers->get('X-AegisOneProxy-Public-Key', ''));
        $keyChanged = $publicKey !== '' && Ipam::isWireGuardKey($publicKey) && $publicKey !== $key['public_key'];
        if ($keyChanged) {
            $update['public_key'] = $publicKey;
        }
        $applied = $request->query->get('revision');
        if (is_numeric($applied)) {
            $update['applied_revision'] = (int) $applied;
        }
        NodeMeshKey::upsert($nodeId, $update);
        if ($keyChanged) {
            // Every other node needs the new peer: push to them now.
            AegisOneProxyService::pushQuietly();
        }

        $revision = AegisOneProxyService::revision();
        if ($revision === 0) {
            $revision = AegisOneProxyService::bump();
        }
        if (is_numeric($applied) && (int) $applied === $revision) {
            return new Response('', 304);
        }

        return ApiResponse::success(AegisOneProxyService::topology($revision), 'Topology', 200);
    }
}
