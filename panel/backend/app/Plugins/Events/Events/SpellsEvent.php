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

class SpellsEvent implements PluginEvent
{
    // Spells Management Events
    /**
     * Callback: array spells list.
     */
    public static function onSpellsRetrieved(): string
    {
        return 'aegisone:admin:spells:retrieved';
    }

    /**
     * Callback: int spell id, array spell data.
     */
    public static function onSpellRetrieved(): string
    {
        return 'aegisone:admin:spells:spell:retrieved';
    }

    /**
     * Callback: array spell data.
     */
    public static function onSpellCreated(): string
    {
        return 'aegisone:admin:spells:spell:created';
    }

    /**
     * Callback: int spell id, array old data, array new data.
     */
    public static function onSpellUpdated(): string
    {
        return 'aegisone:admin:spells:spell:updated';
    }

    /**
     * Callback: int spell id, array spell data.
     */
    public static function onSpellDeleted(): string
    {
        return 'aegisone:admin:spells:spell:deleted';
    }

    /**
     * Callback: int realm id, array spells.
     */
    public static function onSpellsByRealmRetrieved(): string
    {
        return 'aegisone:admin:spells:by:realm:retrieved';
    }

    /**
     * Callback: int realm id, array spells, array reordered_by.
     */
    public static function onSpellsReordered(): string
    {
        return 'aegisone:admin:spells:reordered';
    }

    /**
     * Callback: array import data, array results.
     */
    public static function onSpellsImported(): string
    {
        return 'aegisone:admin:spells:spells:imported';
    }

    /**
     * Callback: int spell id, array export data.
     */
    public static function onSpellExported(): string
    {
        return 'aegisone:admin:spells:spell:exported';
    }

    // Spell Variables Events
    /**
     * Callback: int spell id, array variables.
     */
    public static function onSpellVariablesRetrieved(): string
    {
        return 'aegisone:admin:spells:variables:retrieved';
    }

    /**
     * Callback: int spell id, array variable data.
     */
    public static function onSpellVariableCreated(): string
    {
        return 'aegisone:admin:spells:variable:created';
    }

    /**
     * Callback: int variable id, array old data, array new data.
     */
    public static function onSpellVariableUpdated(): string
    {
        return 'aegisone:admin:spells:variable:updated';
    }

    /**
     * Callback: int variable id, array variable data.
     */
    public static function onSpellVariableDeleted(): string
    {
        return 'aegisone:admin:spells:variable:deleted';
    }

    // Spells Error Events
    /**
     * Callback: string error message, array context.
     */
    public static function onSpellsError(): string
    {
        return 'aegisone:admin:spells:error';
    }

    /**
     * Callback: int spell id, string error message.
     */
    public static function onSpellNotFound(): string
    {
        return 'aegisone:admin:spells:spell:not:found';
    }
}
