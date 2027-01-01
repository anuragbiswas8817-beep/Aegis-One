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

class QuilldEvent implements PluginEvent
{
    /**
     * Callback: array auth context.
     */
    public static function onQuilldSftpAuthenticated(): string
    {
        return 'aegisone:quilld:sftp:authenticated';
    }

    /**
     * Callback: array webspace.
     */
    public static function onQuilldWebSpaceRetrieved(): string
    {
        return 'aegisone:quilld:webspace:retrieved';
    }

    /**
     * Callback: array webspace.
     */
    public static function onQuilldWebSpaceUpdated(): string
    {
        return 'aegisone:quilld:webspace:updated';
    }

    /**
     * Callback: array webspace, array install.
     */
    public static function onQuilldInstallRetrieved(): string
    {
        return 'aegisone:quilld:install:retrieved';
    }

    /**
     * Callback: array webspace.
     */
    public static function onQuilldInstallCompleted(): string
    {
        return 'aegisone:quilld:install:completed';
    }

    /**
     * Callback: array transfer.
     */
    public static function onQuilldTransferStatusReported(): string
    {
        return 'aegisone:quilld:transfer:status';
    }

    /**
     * Callback: array activity.
     */
    public static function onQuilldActivityLogged(): string
    {
        return 'aegisone:quilld:activity:logged';
    }

    /**
     * Callback: array config.
     */
    public static function onQuilldConfigRetrieved(): string
    {
        return 'aegisone:quilld:config:retrieved';
    }
}
