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

class ServerDatabaseEvent implements PluginEvent
{
    // Server Database Events
    /**
     * Callback: string server uuid, array database data.
     */
    public static function onServerDatabaseCreated(): string
    {
        return 'aegisone:user:server:database:created';
    }

    /**
     * Callback: string server uuid, int database id, array updated data.
     */
    public static function onServerDatabaseUpdated(): string
    {
        return 'aegisone:user:server:database:updated';
    }

    /**
     * Callback: string server uuid, int database id.
     */
    public static function onServerDatabaseDeleted(): string
    {
        return 'aegisone:user:server:database:deleted';
    }

    // Error Events
    /**
     * Callback: string error message, array context.
     */
    public static function onServerDatabaseError(): string
    {
        return 'aegisone:user:server:database:error';
    }
}
