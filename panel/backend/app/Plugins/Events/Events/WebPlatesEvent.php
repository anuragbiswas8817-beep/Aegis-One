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

class WebPlatesEvent implements PluginEvent
{
    /**
     * Callback: array plate data.
     */
    public static function onWebPlateCreated(): string
    {
        return 'aegisone:admin:web_plates:plate:created';
    }

    /**
     * Callback: int plate id, array plate data.
     */
    public static function onWebPlateUpdated(): string
    {
        return 'aegisone:admin:web_plates:plate:updated';
    }

    /**
     * Callback: int plate id, array plate data.
     */
    public static function onWebPlateDeleted(): string
    {
        return 'aegisone:admin:web_plates:plate:deleted';
    }
}
