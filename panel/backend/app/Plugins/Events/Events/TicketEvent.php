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

class TicketEvent implements PluginEvent
{
    /**
     * Callback: array ticket data, int ticket id, string user uuid.
     */
    public static function onTicketCreated(): string
    {
        return 'aegisone:ticket:created';
    }

    /**
     * Callback: array ticket data, array updated data, string user uuid.
     */
    public static function onTicketUpdated(): string
    {
        return 'aegisone:ticket:updated';
    }

    /**
     * Callback: array ticket data, string user uuid.
     */
    public static function onTicketDeleted(): string
    {
        return 'aegisone:ticket:deleted';
    }

    /**
     * Callback: array ticket data, array message data, int message id, string user uuid.
     */
    public static function onTicketMessageCreated(): string
    {
        return 'aegisone:ticket:message:created';
    }

    /**
     * Callback: array ticket data, int message id, string user uuid.
     */
    public static function onTicketMessageDeleted(): string
    {
        return 'aegisone:ticket:message:deleted';
    }

    /**
     * Callback: array ticket data, array attachment data, int attachment id, string user uuid.
     */
    public static function onTicketAttachmentCreated(): string
    {
        return 'aegisone:ticket:attachment:created';
    }

    /**
     * Callback: array ticket data, int attachment id, string user uuid.
     */
    public static function onTicketAttachmentDeleted(): string
    {
        return 'aegisone:ticket:attachment:deleted';
    }

    /**
     * Callback: array ticket data, string old status, string new status, string user uuid.
     */
    public static function onTicketStatusChanged(): string
    {
        return 'aegisone:ticket:status:changed';
    }

    /**
     * Callback: array ticket data, string user uuid.
     */
    public static function onTicketClosed(): string
    {
        return 'aegisone:ticket:closed';
    }

    /**
     * Callback: array ticket data, string user uuid.
     */
    public static function onTicketReopened(): string
    {
        return 'aegisone:ticket:reopened';
    }

    /**
     * Callback: array category data, int category id, string user uuid.
     */
    public static function onTicketCategoryCreated(): string
    {
        return 'aegisone:ticket:category:created';
    }

    /**
     * Callback: array category data, array updated data, int category id, string user uuid.
     */
    public static function onTicketCategoryUpdated(): string
    {
        return 'aegisone:ticket:category:updated';
    }

    /**
     * Callback: array category data, int category id, string user uuid.
     */
    public static function onTicketCategoryDeleted(): string
    {
        return 'aegisone:ticket:category:deleted';
    }

    /**
     * Callback: array status data, int status id, string user uuid.
     */
    public static function onTicketStatusCreated(): string
    {
        return 'aegisone:ticket:status:created';
    }

    /**
     * Callback: array status data, array updated data, int status id, string user uuid.
     */
    public static function onTicketStatusUpdated(): string
    {
        return 'aegisone:ticket:status:updated';
    }

    /**
     * Callback: array status data, int status id, string user uuid.
     */
    public static function onTicketStatusDeleted(): string
    {
        return 'aegisone:ticket:status:deleted';
    }

    /**
     * Callback: array priority data, int priority id, string user uuid.
     */
    public static function onTicketPriorityCreated(): string
    {
        return 'aegisone:ticket:priority:created';
    }

    /**
     * Callback: array priority data, array updated data, int priority id, string user uuid.
     */
    public static function onTicketPriorityUpdated(): string
    {
        return 'aegisone:ticket:priority:updated';
    }

    /**
     * Callback: array priority data, int priority id, string user uuid.
     */
    public static function onTicketPriorityDeleted(): string
    {
        return 'aegisone:ticket:priority:deleted';
    }

    /**
     * Callback: array ticket data, array message data, array updated data, int message id, string user uuid.
     */
    public static function onTicketMessageUpdated(): string
    {
        return 'aegisone:ticket:message:updated';
    }

    /**
     * Callback: array ticket data, array attachment data, array updated data, int attachment id, string user uuid.
     */
    public static function onTicketAttachmentUpdated(): string
    {
        return 'aegisone:ticket:attachment:updated';
    }
}
