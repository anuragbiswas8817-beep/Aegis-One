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

class AegisOneZeroTrustEvent implements PluginEvent
{
    // AegisOneZeroTrust Configuration Events
    /**
     * Callback: array config data.
     */
    public static function onAegisOneZeroTrustConfigRetrieved(): string
    {
        return 'aegisone:admin:aegisonezerotrust:config:retrieved';
    }

    /**
     * Callback: array old config, array new config.
     */
    public static function onAegisOneZeroTrustConfigUpdated(): string
    {
        return 'aegisone:admin:aegisonezerotrust:config:updated';
    }

    // AegisOneZeroTrust Scan Events
    /**
     * Callback: string server uuid, array scan data.
     */
    public static function onAegisOneZeroTrustScanStarted(): string
    {
        return 'aegisone:admin:aegisonezerotrust:scan:started';
    }

    /**
     * Callback: string server uuid, array scan results.
     */
    public static function onAegisOneZeroTrustScanCompleted(): string
    {
        return 'aegisone:admin:aegisonezerotrust:scan:completed';
    }

    /**
     * Callback: array logs data.
     */
    public static function onAegisOneZeroTrustLogsRetrieved(): string
    {
        return 'aegisone:admin:aegisonezerotrust:logs:retrieved';
    }

    // AegisOneZeroTrust Error Events
    /**
     * Callback: string error message, array context.
     */
    public static function onAegisOneZeroTrustError(): string
    {
        return 'aegisone:admin:aegisonezerotrust:error';
    }

    /**
     * Callback: string server uuid, string error message.
     */
    public static function onAegisOneZeroTrustScanError(): string
    {
        return 'aegisone:admin:aegisonezerotrust:scan:error';
    }
}
