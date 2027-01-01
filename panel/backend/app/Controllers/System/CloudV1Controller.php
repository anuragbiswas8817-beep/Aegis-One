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
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Controllers\System;

use App\App;
use App\Cache\Cache;
use App\Helpers\ApiResponse;
use OpenApi\Attributes as OA;
use App\Config\ConfigInterface;
use App\Helpers\DemoCloudHelper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AegisOneCloud\AegisOneCloudClient;
use App\Services\AegisOneCloud\AegisOnePremium;
use App\Services\AegisOneCloud\AegisOneMemberResolver;
use App\Services\AegisOneCloud\AegisOneCloudException;

class CloudV1Controller
{
    public const CACHE_SUMMARY = 'aegisonecloud:sync:summary';
    public const CACHE_PRODUCTS = 'aegisonecloud:sync:products';

    #[OA\Get(
        path: '/api/cloud/v1/status',
        summary: 'AegisOne Cloud link status',
        tags: ['System - AegisOne Cloud'],
        security: [['PanelAccess' => []]]
    )]
    public function status(Request $request): Response
    {
        if (DemoCloudHelper::isBlocked()) {
            return ApiResponse::success([
                'linked' => false,
                'demo_mode' => true,
                'cloud_disabled' => true,
                'has_identity_keys' => false,
                'has_access_keys' => false,
                'team_uuid' => null,
                'team_name' => null,
                'aegisone_user_id' => null,
                'cloud_id' => null,
                'cloud_name' => null,
                'linked_at' => null,
                'last_sync_at' => null,
                'panel_version' => defined('APP_VERSION') ? (string) APP_VERSION : null,
            ], 'Cloud is disabled on demo instances', 200);
        }

        $config = App::getInstance(true)->getConfig();

        $teamUuid = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_TEAM_UUID, '') ?? ''));
        $aegisoneUserId = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, '') ?? ''));
        $linkedAt = $config->getSetting(ConfigInterface::AEGISONECLOUD_LINKED_AT, null);
        $lastSyncedAt = $config->getSetting(ConfigInterface::AEGISONECLOUD_LAST_SYNCED_AT, null);
        $hasIdentity = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_CLOUD_PUBLIC_KEY, '') ?? '')) !== ''
            && trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_CLOUD_PRIVATE_KEY, '') ?? '')) !== '';
        $hasAccess = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_ACCESS_PUBLIC_KEY, '') ?? '')) !== ''
            && trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_ACCESS_PRIVATE_KEY, '') ?? '')) !== '';

        $linked = $hasIdentity && ($linkedAt || ($teamUuid !== '' && $aegisoneUserId !== ''));

        return ApiResponse::success([
            'linked' => $linked,
            'has_identity_keys' => $hasIdentity,
            'has_access_keys' => $hasAccess,
            'team_uuid' => $teamUuid !== '' ? $teamUuid : null,
            'team_name' => $config->getSetting(ConfigInterface::AEGISONECLOUD_TEAM_NAME, '') ?: null,
            'aegisone_user_id' => $aegisoneUserId !== '' ? $aegisoneUserId : null,
            'cloud_id' => $config->getSetting(ConfigInterface::AEGISONECLOUD_CLOUD_ID, '') ?: null,
            'cloud_name' => $config->getSetting(ConfigInterface::AEGISONECLOUD_CLOUD_NAME, '') ?: null,
            'linked_at' => $linkedAt,
            'last_sync_at' => $lastSyncedAt,
            'panel_version' => defined('APP_VERSION') ? (string) APP_VERSION : null,
        ], 'Cloud status retrieved', 200);
    }

    #[OA\Post(
        path: '/api/cloud/v1/sync',
        summary: 'Pull AegisOne summary + purchases into panel cache',
        tags: ['System - AegisOne Cloud'],
        security: [['PanelAccess' => []]]
    )]
    public function sync(Request $request): Response
    {
        try {
            $result = self::runSync();

            return ApiResponse::success($result, 'Cloud sync completed', 200);
        } catch (AegisOneCloudException $e) {
            $status = $e->getHttpStatusCode();
            if ($status === 401) {
                $status = 503;
            }

            return ApiResponse::error($e->getMessage(), $e->getErrorCode(), $status);
        } catch (\Throwable $e) {
            App::getInstance(true)->getLogger()->error('AegisOne cloud sync failed: ' . $e->getMessage());

            return ApiResponse::error('Cloud sync failed: ' . $e->getMessage(), 'CLOUD_SYNC_FAILED', 500);
        }
    }

    /**
     * Shared sync used by AegisOne → panel and admin UI.
     *
     * @throws AegisOneCloudException
     *
     * @return array<string, mixed>
     */
    public static function runSync(): array
    {
        DemoCloudHelper::assertAllowed();

        $config = App::getInstance(true)->getConfig();
        $client = new AegisOneCloudClient();

        if (!$client->isConfigured()) {
            throw new AegisOneCloudException(
                'AegisOne Panel API identity keys (FCPUB/FCPRIV) are not configured.',
                'CLOUD_CREDENTIALS_NOT_CONFIGURED',
                503
            );
        }

        $aegisoneUserId = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, '') ?? ''));
        if ($aegisoneUserId !== '') {
            $client = $client->withMemberUserUuid($aegisoneUserId);
        }

        try {
            $summary = $client->getSummary();
            AegisOnePremium::persistFromSummary($summary);
        } catch (AegisOneCloudException $e) {
            // Keep cached Premium through AegisOne outages until expires_at.
            AegisOnePremium::retainOnUpstreamFailure($e);
            throw $e;
        }

        $products = $client->getPurchasedProducts(1, 100);

        Cache::put(self::CACHE_SUMMARY, $summary, 600);
        Cache::put(self::CACHE_PRODUCTS, $products, 600);

        // Refresh email→AegisOne member map when possible.
        $membersSynced = 0;
        try {
            $syncResult = AegisOneMemberResolver::syncTeamMembers($client);
            $membersSynced = (int) ($syncResult['synced'] ?? 0);
        } catch (\Throwable) {
            $membersSynced = 0;
        }

        $timestamp = gmdate('c');
        $config->setSetting(ConfigInterface::AEGISONECLOUD_LAST_SYNCED_AT, $timestamp);

        $purchaseCount = 0;
        if (isset($products['purchases']) && is_array($products['purchases'])) {
            $purchaseCount = count($products['purchases']);
        } elseif (isset($products['items']) && is_array($products['items'])) {
            $purchaseCount = count($products['items']);
        } elseif (array_is_list($products)) {
            $purchaseCount = count($products);
        }

        return [
            'synced_at' => $timestamp,
            'last_sync_at' => $timestamp,
            'summary' => $summary,
            'purchases_count' => $purchaseCount,
            'members_synced' => $membersSynced,
            'team_uuid' => $config->getSetting(ConfigInterface::AEGISONECLOUD_TEAM_UUID, '') ?: null,
            'aegisone_user_id' => $aegisoneUserId !== '' ? $aegisoneUserId : null,
            'premium' => AegisOnePremium::statusPayload(),
        ];
    }
}
