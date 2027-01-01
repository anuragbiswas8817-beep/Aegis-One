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

class LdapProvidersEvent implements PluginEvent
{
    /**
     * Callback: string|null user uuid, array provider.
     */
    public static function onLdapProviderCreated(): string
    {
        return 'aegisone:ldap:provider:create';
    }

    /**
     * Callback: string|null user uuid, array provider, array changed fields.
     */
    public static function onLdapProviderUpdated(): string
    {
        return 'aegisone:ldap:provider:update';
    }

    /**
     * Callback: string|null user uuid, array provider.
     */
    public static function onLdapProviderDeleted(): string
    {
        return 'aegisone:ldap:provider:delete';
    }
}
