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

namespace App\Services\AegisOneCloud;

use App\App;
use App\Config\ConfigInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Resolves the AegisOne team member id for X-Panel-User-Uuid.
 *
 * Never asks humans to paste AegisOne user ids. Preferred match order:
 * 1) AegisOne user uuid map
 * 2) Email (case-insensitive) from last /panel/team/members sync
 * 3) Stored OAuth authorizer for the linking admin
 */
class AegisOneMemberResolver
{
    public const UNMAPPED_MESSAGE = 'Link your AegisOne account or ask your team owner to invite a matching email. Member actions run as your AegisOne identity automatically you never need to enter a AegisOne user id.';

    /**
     * @param array<string, mixed>|null $user AegisOne user row from auth middleware
     */
    public static function resolveForUser(?array $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $config = App::getInstance(true)->getConfig();
        $aegisoneUuid = trim((string) ($user['uuid'] ?? ''));
        $email = strtolower(trim((string) ($user['email'] ?? '')));

        $map = self::readMemberMap($config);

        if ($aegisoneUuid !== '' && isset($map['by_aegisone_uuid'][$aegisoneUuid])) {
            return self::normalizeAegisOneId($map['by_aegisone_uuid'][$aegisoneUuid]);
        }

        if ($email !== '' && isset($map['by_email'][$email])) {
            return self::normalizeAegisOneId($map['by_email'][$email]);
        }

        $authorizerAegisOne = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, '') ?? ''));
        $linkingAegisOne = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_UUID, '') ?? ''));
        if ($authorizerAegisOne !== '' && $aegisoneUuid !== '' && $linkingAegisOne !== '' && hash_equals($linkingAegisOne, $aegisoneUuid)) {
            return self::normalizeAegisOneId($authorizerAegisOne);
        }

        return null;
    }

    public static function resolveFromRequest(?Request $request): ?string
    {
        if ($request === null) {
            return null;
        }

        $user = $request->attributes->get('user');

        return self::resolveForUser(is_array($user) ? $user : null);
    }

    /**
     * Persist OAuth authorizer + team metadata after a successful link.
     *
     * @param array<string, mixed> $meta Optional AegisOne finish metadata
     */
    public static function persistLinkIdentity(
        ?string $teamUuid,
        ?string $aegisoneUserId,
        ?string $linkingAegisOneUuid,
        array $meta = [],
    ): void {
        $config = App::getInstance(true)->getConfig();

        $team = trim((string) ($teamUuid ?? ''));
        if ($team !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_UUID, $team);
        }

        $aegisoneId = self::normalizeAegisOneId($aegisoneUserId);
        if ($aegisoneId !== null) {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, $aegisoneId);
        }

        $aegisoneUuid = trim((string) ($linkingAegisOneUuid ?? ''));
        if ($aegisoneUuid !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_UUID, $aegisoneUuid);
        }

        $email = strtolower(trim((string) ($meta['aegisone_user_email'] ?? $meta['email'] ?? '')));
        if ($email !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_EMAIL, $email);
        }

        $name = trim((string) ($meta['aegisone_user_name'] ?? $meta['name'] ?? ''));
        if ($name !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_NAME, $name);
        }

        $teamName = trim((string) ($meta['team_name'] ?? ''));
        if ($teamName !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_NAME, $teamName);
        }

        $teamSlug = trim((string) ($meta['team_slug'] ?? ''));
        if ($teamSlug !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_SLUG, $teamSlug);
        }

        $cloudId = trim((string) ($meta['cloud_id'] ?? ''));
        if ($cloudId !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_CLOUD_ID, $cloudId);
        }

        $cloudName = trim((string) ($meta['cloud_name'] ?? ''));
        if ($cloudName !== '') {
            $config->setSetting(ConfigInterface::AEGISONECLOUD_CLOUD_NAME, $cloudName);
        }

        $map = self::readMemberMap($config);
        if ($aegisoneId !== null) {
            if ($aegisoneUuid !== '') {
                $map['by_aegisone_uuid'][$aegisoneUuid] = $aegisoneId;
            }
            if ($email !== '') {
                $map['by_email'][$email] = $aegisoneId;
            }
        }
        self::writeMemberMap($config, $map);
    }

    /**
     * Sync AegisOne team members and rebuild the email / uuid map.
     *
     * @return array{synced: int, map: array<string, mixed>}
     */
    public static function syncTeamMembers(AegisOneCloudClient $client, ?string $linkingAegisOneUuid = null): array
    {
        $config = App::getInstance(true)->getConfig();
        $map = self::readMemberMap($config);
        $page = 1;
        $synced = 0;

        do {
            $payload = $client->getTeamMembers($page, 100);
            $members = self::extractMembersList($payload);
            if ($members === []) {
                break;
            }

            foreach ($members as $member) {
                $aegisoneId = self::extractMemberAegisOneId($member);
                if ($aegisoneId === null) {
                    continue;
                }

                $memberEmail = strtolower(trim((string) ($member['email'] ?? $member['user']['email'] ?? '')));
                if ($memberEmail !== '') {
                    $map['by_email'][$memberEmail] = $aegisoneId;
                }

                ++$synced;
            }

            ++$page;
            $hasMore = count($members) >= 100;
        } while ($hasMore && $page <= 20);

        if ($linkingAegisOneUuid !== null && $linkingAegisOneUuid !== '') {
            $authorizer = self::normalizeAegisOneId(
                $config->getSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, '')
            );
            if ($authorizer !== null) {
                $map['by_aegisone_uuid'][$linkingAegisOneUuid] = $authorizer;
            }
        }

        $map['synced_at'] = gmdate('c');
        self::writeMemberMap($config, $map);

        return ['synced' => $synced, 'map' => $map];
    }

    /**
     * Wipe all AegisOne link state (team, authorizer, member map, display metadata).
     * Does not touch panel identity / access keys caller clears those separately.
     */
    public static function clearLinkState(): void
    {
        $config = App::getInstance(true)->getConfig();
        $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_UUID, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_NAME, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_TEAM_SLUG, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_USER_ID, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_AEGISONE_UUID, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_EMAIL, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_AUTHORIZER_NAME, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_CLOUD_ID, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_CLOUD_NAME, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_MEMBER_MAP, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_MEMBER_USER_UUID, null);
        $config->setSetting(ConfigInterface::AEGISONECLOUD_LINKED_AT, null);
    }

    /**
     * @return array{
     *   by_email: array<string, string>,
     *   by_aegisone_uuid: array<string, string>,
     *   synced_at: string|null
     * }
     */
    private static function readMemberMap(object $config): array
    {
        $raw = trim((string) ($config->getSetting(ConfigInterface::AEGISONECLOUD_MEMBER_MAP, '') ?? ''));
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = [];
        }

        return [
            'by_email' => is_array($decoded['by_email'] ?? null) ? $decoded['by_email'] : [],
            'by_aegisone_uuid' => is_array($decoded['by_aegisone_uuid'] ?? null) ? $decoded['by_aegisone_uuid'] : [],
            'synced_at' => isset($decoded['synced_at']) ? (string) $decoded['synced_at'] : null,
        ];
    }

    /**
     * @param array{by_email: array<string, string>, by_aegisone_uuid: array<string, string>, synced_at: string|null} $map
     */
    private static function writeMemberMap(object $config, array $map): void
    {
        $config->setSetting(ConfigInterface::AEGISONECLOUD_MEMBER_MAP, json_encode([
            'by_email' => $map['by_email'] ?? [],
            'by_aegisone_uuid' => $map['by_aegisone_uuid'] ?? [],
            'synced_at' => $map['synced_at'] ?? gmdate('c'),
        ], JSON_THROW_ON_ERROR));
    }

    private static function normalizeAegisOneId(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $id = trim((string) $value);
        if ($id === '' || !preg_match('/^\d+$/', $id)) {
            return null;
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return list<array<string, mixed>>
     */
    private static function extractMembersList(array $payload): array
    {
        if (isset($payload['members']) && is_array($payload['members'])) {
            return array_values(array_filter($payload['members'], 'is_array'));
        }
        if (isset($payload['data']) && is_array($payload['data'])) {
            $inner = $payload['data'];
            if (isset($inner['members']) && is_array($inner['members'])) {
                return array_values(array_filter($inner['members'], 'is_array'));
            }
            if (array_is_list($inner)) {
                return array_values(array_filter($inner, 'is_array'));
            }
        }
        if (array_is_list($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        return [];
    }

    /**
     * @param array<string, mixed> $member
     */
    private static function extractMemberAegisOneId(array $member): ?string
    {
        foreach (['id', 'user_id', 'aegisone_user_id', 'uuid'] as $key) {
            if (isset($member[$key])) {
                $normalized = self::normalizeAegisOneId($member[$key]);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        if (isset($member['user']) && is_array($member['user'])) {
            return self::extractMemberAegisOneId($member['user']);
        }

        return null;
    }
}
