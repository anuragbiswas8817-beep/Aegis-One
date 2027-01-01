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

export { AEGISONE_HOST_VERSION, createAegisOneHostApi } from '@/lib/plugin-sdk/host-api';
export { pluginEventBus } from '@/lib/plugin-sdk/event-bus';
export { pluginActionHooks } from '@/lib/plugin-sdk/action-hooks';
export { AEGISONE_EVENTS, AEGISONE_ACTIONS } from '@/lib/plugin-sdk/ids';
export {
    pluginModalRegistry,
    pluginSearchRegistry,
    pluginShortcutRegistry,
    normalizeCombo,
    eventToCombo,
} from '@/lib/plugin-sdk/registries';
export { installPostMessageBusBridge } from '@/lib/plugin-sdk/postmessage-bridge';
export { bindAegisOneActionClicks } from '@/lib/plugin-sdk/data-aegisone-action';
export type { AegisOneHostApi } from '@/lib/plugin-sdk/types';
