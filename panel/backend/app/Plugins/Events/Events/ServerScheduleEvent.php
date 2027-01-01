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

class ServerScheduleEvent implements PluginEvent
{
    // Server Schedule Events
    /**
     * Callback: string server uuid, array schedule data.
     */
    public static function onServerScheduleCreated(): string
    {
        return 'aegisone:user:server:schedule:created';
    }

    /**
     * Callback: string server uuid, int schedule id, array updated data.
     */
    public static function onServerScheduleUpdated(): string
    {
        return 'aegisone:user:server:schedule:updated';
    }

    /**
     * Callback: string server uuid, int schedule id.
     */
    public static function onServerScheduleDeleted(): string
    {
        return 'aegisone:user:server:schedule:deleted';
    }

    /**
     * Callback: string server uuid, int schedule id.
     */
    public static function onServerScheduleTriggered(): string
    {
        return 'aegisone:user:server:schedule:triggered';
    }

    // Error Events
    /**
     * Callback: string error message, array context.
     */
    public static function onServerScheduleError(): string
    {
        return 'aegisone:user:server:schedule:error';
    }
}
