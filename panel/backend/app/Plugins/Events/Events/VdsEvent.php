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

class VdsEvent implements PluginEvent
{
    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsCreated(): string
    {
        return 'aegisone:vds:created';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array changed fields, array context.
     */
    public static function onVdsUpdated(): string
    {
        return 'aegisone:vds:updated';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsDeleted(): string
    {
        return 'aegisone:vds:deleted';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string action, string task id, array context.
     */
    public static function onVdsPowerAction(): string
    {
        return 'aegisone:vds:power:action';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string reinstall id, array context.
     */
    public static function onVdsReinstalled(): string
    {
        return 'aegisone:vds:reinstall';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsSuspended(): string
    {
        return 'aegisone:vds:suspended';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsUnsuspended(): string
    {
        return 'aegisone:vds:unsuspended';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string backup id, array context.
     */
    public static function onVdsBackupCreated(): string
    {
        return 'aegisone:vds:backup:create';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string volid, array context.
     */
    public static function onVdsBackupDeleted(): string
    {
        return 'aegisone:vds:backup:delete';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string restore id, string volid, array context.
     */
    public static function onVdsBackupRestored(): string
    {
        return 'aegisone:vds:backup:restore';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, int subuser id, array context.
     */
    public static function onVdsSubuserCreated(): string
    {
        return 'aegisone:vds:subuser:create';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, int subuser id, array context.
     */
    public static function onVdsSubuserDeleted(): string
    {
        return 'aegisone:vds:subuser:delete';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array dns/network payload, array context.
     */
    public static function onVdsNetworkUpdated(): string
    {
        return 'aegisone:vds:network:update';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array qemu payload, array context.
     */
    public static function onVdsQemuHardwareUpdated(): string
    {
        return 'aegisone:vds:qemu:hardware:update';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, string volid, array context.
     */
    public static function onVdsIsoMounted(): string
    {
        return 'aegisone:vds:iso:mount';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsIsoUnmounted(): string
    {
        return 'aegisone:vds:iso:unmount';
    }

    /**
     * Callback: string|null user uuid, int vds instance id, int vmid, array context.
     */
    public static function onVdsConsoleAccessed(): string
    {
        return 'aegisone:vds:console:access';
    }
}
