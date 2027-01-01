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

namespace App\Plugins\Events\Events;

use App\Plugins\Events\PluginEvent;

class WebSpaceEvent implements PluginEvent
{
    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array webspace, array context.
     */
    public static function onWebSpaceCreated(): string
    {
        return 'aegisone:webspace:created';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array changed fields, array context.
     */
    public static function onWebSpaceUpdated(): string
    {
        return 'aegisone:webspace:updated';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array context.
     */
    public static function onWebSpaceDeleted(): string
    {
        return 'aegisone:webspace:deleted';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array context.
     */
    public static function onWebSpaceSuspended(): string
    {
        return 'aegisone:webspace:suspended';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array context.
     */
    public static function onWebSpaceUnsuspended(): string
    {
        return 'aegisone:webspace:unsuspended';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array context.
     */
    public static function onWebSpaceReinstalled(): string
    {
        return 'aegisone:webspace:reinstall';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string|null backup uuid, array context.
     */
    public static function onWebSpaceBackupCreated(): string
    {
        return 'aegisone:webspace:backup:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string backup uuid, array context.
     */
    public static function onWebSpaceBackupDeleted(): string
    {
        return 'aegisone:webspace:backup:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string backup uuid, array context.
     */
    public static function onWebSpaceBackupRestored(): string
    {
        return 'aegisone:webspace:backup:restore';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int subuser id, array context.
     */
    public static function onWebSpaceSubuserCreated(): string
    {
        return 'aegisone:webspace:subuser:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int subuser id, array context.
     */
    public static function onWebSpaceSubuserUpdated(): string
    {
        return 'aegisone:webspace:subuser:update';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int subuser id, array context.
     */
    public static function onWebSpaceSubuserDeleted(): string
    {
        return 'aegisone:webspace:subuser:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int database id, array context.
     */
    public static function onWebSpaceDatabaseCreated(): string
    {
        return 'aegisone:webspace:database:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int database id, array context.
     */
    public static function onWebSpaceDatabaseDeleted(): string
    {
        return 'aegisone:webspace:database:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int schedule id, array context.
     */
    public static function onWebSpaceScheduleCreated(): string
    {
        return 'aegisone:webspace:schedule:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int schedule id, array context.
     */
    public static function onWebSpaceScheduleUpdated(): string
    {
        return 'aegisone:webspace:schedule:update';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int schedule id, array context.
     */
    public static function onWebSpaceScheduleDeleted(): string
    {
        return 'aegisone:webspace:schedule:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int mailbox id, array context.
     */
    public static function onWebSpaceMailboxCreated(): string
    {
        return 'aegisone:webspace:mailbox:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int mailbox id, array context.
     */
    public static function onWebSpaceMailboxDeleted(): string
    {
        return 'aegisone:webspace:mailbox:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string path, array context.
     */
    public static function onWebSpaceDirectoryCreated(): string
    {
        return 'aegisone:webspace:directory:create';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array paths, array context.
     */
    public static function onWebSpaceFilesDeleted(): string
    {
        return 'aegisone:webspace:files:delete';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array context.
     */
    public static function onWebSpaceConsoleAccessed(): string
    {
        return 'aegisone:webspace:console:access';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array zone.
     */
    public static function onWebSpaceDnsZoneLinked(): string
    {
        return 'aegisone:webspace:dns:zone:linked';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int zone id.
     */
    public static function onWebSpaceDnsZoneUnlinked(): string
    {
        return 'aegisone:webspace:dns:zone:unlinked';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array record.
     */
    public static function onWebSpaceDnsRecordCreated(): string
    {
        return 'aegisone:webspace:dns:record:created';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array record.
     */
    public static function onWebSpaceDnsRecordUpdated(): string
    {
        return 'aegisone:webspace:dns:record:updated';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string record id.
     */
    public static function onWebSpaceDnsRecordDeleted(): string
    {
        return 'aegisone:webspace:dns:record:deleted';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array account.
     */
    public static function onWebSpaceSftpAccountCreated(): string
    {
        return 'aegisone:webspace:sftp:account:created';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, array account.
     */
    public static function onWebSpaceSftpAccountUpdated(): string
    {
        return 'aegisone:webspace:sftp:account:updated';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int account id.
     */
    public static function onWebSpaceSftpAccountDeleted(): string
    {
        return 'aegisone:webspace:sftp:account:deleted';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, int account id.
     */
    public static function onWebSpaceSftpPasswordReset(): string
    {
        return 'aegisone:webspace:sftp:password:reset';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string app, array context.
     */
    public static function onWebSpaceAppInstalled(): string
    {
        return 'aegisone:webspace:app:installed';
    }

    /**
     * Callback: string|null user uuid, string webspace uuid, string uuid_short, string app, array context.
     */
    public static function onWebSpaceAppUpdated(): string
    {
        return 'aegisone:webspace:app:updated';
    }
}
