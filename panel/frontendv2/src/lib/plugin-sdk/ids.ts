/*
This file is part of AegisOne.

Copyright (C) 2025 MythicalSystems Studios
Copyright (C) 2025 AegisOne Contributors
Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published
by the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

See the LICENSE file or <https://www.gnu.org/licenses/>.
*/

/** Canonical Frontend Power SDK event / action IDs. */
export const AEGISONE_EVENTS = {
    HOST_READY: 'aegisone:host:ready',
    ROUTE_CHANGE: 'aegisone:route:change',
    PAGE_MOUNT: 'aegisone:page:mount',
    PAGE_UNMOUNT: 'aegisone:page:unmount',
    THEME_CHANGE: 'aegisone:theme:change',
    UI_PACK_CHANGE: 'aegisone:uipack:change',
    SESSION_CHANGE: 'aegisone:session:change',
    SERVER_CONTEXT: 'aegisone:server:context',
    SERVER_POWER_RESULT: 'aegisone:server:power:result',
    SERVER_CONSOLE_READY: 'aegisone:server:console:ready',
    FILES_SAVED: 'aegisone:files:saved',
    FILES_SELECTION: 'aegisone:files:selection',
    API_ERROR: 'aegisone:api:error',
} as const;

export const AEGISONE_ACTIONS = {
    SERVER_POWER: 'aegisone:server:power',
    FILES_SAVE: 'aegisone:files:save',
    FILES_UPLOAD: 'aegisone:files:upload',
    FILES_CONTEXTMENU: 'aegisone:files:contextmenu',
    NAV_PUSH: 'aegisone:nav:push',
    FORM_SUBMIT: 'aegisone:form:submit',
    UI_CONFIRM: 'aegisone:ui:confirm',
    API_REQUEST: 'aegisone:api:request',
    SEARCH_QUERY: 'aegisone:search:query',
    SHORTCUT_INVOKE: 'aegisone:shortcut:invoke',
    DATA_ACTION: 'aegisone:data:action',
} as const;

export type AegisOneEventId = (typeof AEGISONE_EVENTS)[keyof typeof AEGISONE_EVENTS] | string;
export type AegisOneActionId = (typeof AEGISONE_ACTIONS)[keyof typeof AEGISONE_ACTIONS] | string;
