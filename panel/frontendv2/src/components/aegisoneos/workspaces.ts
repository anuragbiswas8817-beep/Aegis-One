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

import { toast } from 'sonner';
import type { useAegisOneOs } from './AegisOneOsContext';
import type { OsWorkspace } from './types';

type Os = ReturnType<typeof useAegisOneOs>;
type T = (key: string, params?: Record<string, string>) => string;

export async function promptSaveWorkspace(os: Os, t: T) {
    if (os.windows.length === 0) {
        toast.info(t('aegisoneos.workspaces.empty_desktop'));
        return;
    }
    const name = await os.prompt({
        title: t('aegisoneos.workspaces.save_title'),
        message: t('aegisoneos.workspaces.save_message'),
        defaultValue: t('aegisoneos.workspaces.default_name', { n: String((os.settings.workspaces?.length ?? 0) + 1) }),
        confirmLabel: t('aegisoneos.workspaces.save'),
    });
    if (!name?.trim()) return;
    const saved = os.saveWorkspace(name);
    toast.success(t('aegisoneos.workspaces.saved', { name: saved.name }));
}

export async function confirmRestoreWorkspace(os: Os, t: T, ws: OsWorkspace) {
    if (os.windows.length > 0) {
        const ok = await os.confirm({
            title: t('aegisoneos.workspaces.restore_title', { name: ws.name }),
            message: t('aegisoneos.workspaces.restore_message'),
            confirmLabel: t('aegisoneos.workspaces.restore'),
        });
        if (!ok) return;
    }
    if (os.restoreWorkspace(ws.id)) toast.success(t('aegisoneos.workspaces.restored', { name: ws.name }));
}
