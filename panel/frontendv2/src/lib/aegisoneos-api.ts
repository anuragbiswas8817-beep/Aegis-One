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

import api from './api';

interface ApiResponse<T> {
    success: boolean;
    message: string;
    data: T;
}

export type AegisOneOsNoteColor = 'yellow' | 'blue' | 'green' | 'pink' | 'purple' | 'orange' | 'gray';

export interface AegisOneOsNote {
    id: number;
    title: string;
    content: string;
    color: AegisOneOsNoteColor;
    pinned: boolean;
    created_at: string;
    updated_at: string;
}

export interface AegisOneOsTrashEntry {
    id: string;
    server_uuid: string;
    original_root: string;
    original_name: string;
    is_directory: boolean;
    size: number;
    deleted_at: string;
    trash_path: string;
}

export interface AegisOneOsStateResponse<T> {
    state: T | null;
    revision: number;
    updated_at: string | null;
}

export interface AegisOneOsSessionInfo {
    instance_id: string;
    started_at: number;
    heartbeat_at: number;
    user_agent: string;
    label: string;
}

export interface AegisOneOsSessionAcquireResult {
    session: AegisOneOsSessionInfo;
    stolen: boolean;
    stale_after_seconds: number;
}

/** Client for the AegisOneOS endpoints (desktop state + notes). Server actions use the normal server APIs. */
export const aegisoneOsApi = {
    getState: async <T>(): Promise<AegisOneOsStateResponse<T>> => {
        const res = await api.get<ApiResponse<AegisOneOsStateResponse<T>>>('/user/aegisoneos/state');
        return res.data.data;
    },

    saveState: async <T>(state: T): Promise<{ revision: number; updated_at: string }> => {
        const res = await api.put<ApiResponse<{ revision: number; updated_at: string }>>('/user/aegisoneos/state', {
            state,
        });
        return res.data.data;
    },

    /** Best-effort save while the tab is closing (axios cannot outlive the page). */
    saveStateOnUnload: <T>(state: T): void => {
        try {
            void fetch('/api/user/aegisoneos/state', {
                method: 'PUT',
                credentials: 'include',
                keepalive: true,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ state }),
            });
        } catch {
            // ignore: the debounced save already ran for most changes
        }
    },

    resetState: async (): Promise<void> => {
        await api.delete('/user/aegisoneos/state');
    },

    acquireSession: async (payload: {
        instance_id: string;
        label?: string;
        force?: boolean;
    }): Promise<AegisOneOsSessionAcquireResult> => {
        const res = await api.post<ApiResponse<AegisOneOsSessionAcquireResult>>(
            '/user/aegisoneos/session/acquire',
            payload,
        );
        return res.data.data;
    },

    heartbeatSession: async (instance_id: string): Promise<{ session: AegisOneOsSessionInfo }> => {
        const res = await api.post<ApiResponse<{ session: AegisOneOsSessionInfo }>>(
            '/user/aegisoneos/session/heartbeat',
            { instance_id },
        );
        return res.data.data;
    },

    releaseSession: async (instance_id: string): Promise<void> => {
        await api.post('/user/aegisoneos/session/release', { instance_id });
    },

    /** Best-effort release while the tab is closing. */
    releaseSessionOnUnload: (instance_id: string): void => {
        try {
            void fetch('/api/user/aegisoneos/session/release', {
                method: 'POST',
                credentials: 'include',
                keepalive: true,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ instance_id }),
            });
        } catch {
            // ignore
        }
    },

    listNotes: async (): Promise<AegisOneOsNote[]> => {
        const res = await api.get<ApiResponse<{ notes: AegisOneOsNote[] }>>('/user/aegisoneos/notes');
        return res.data.data.notes ?? [];
    },

    createNote: async (note: Partial<Pick<AegisOneOsNote, 'title' | 'content' | 'color' | 'pinned'>>) => {
        const res = await api.post<ApiResponse<{ note: AegisOneOsNote }>>('/user/aegisoneos/notes', note);
        return res.data.data.note;
    },

    updateNote: async (id: number, note: Partial<Pick<AegisOneOsNote, 'title' | 'content' | 'color' | 'pinned'>>) => {
        const res = await api.put<ApiResponse<{ note: AegisOneOsNote }>>(`/user/aegisoneos/notes/${id}`, note);
        return res.data.data.note;
    },

    deleteNote: async (id: number): Promise<void> => {
        await api.delete(`/user/aegisoneos/notes/${id}`);
    },

    /** Upload a wallpaper image; returns a URL under /attachments/aegisoneos-wallpapers/. */
    uploadWallpaper: async (file: File): Promise<string> => {
        const body = new FormData();
        body.append('wallpaper', file);
        const res = await api.post<ApiResponse<{ wallpaper_url: string }>>('/user/aegisoneos/wallpaper', body, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        return res.data.data.wallpaper_url;
    },

    listTrash: async (): Promise<AegisOneOsTrashEntry[]> => {
        const res = await api.get<ApiResponse<{ entries: AegisOneOsTrashEntry[] }>>('/user/aegisoneos/trash');
        return res.data.data.entries ?? [];
    },

    registerTrash: async (
        entries: Array<{
            uuid: string;
            server_uuid: string;
            original_root: string;
            original_name: string;
            is_directory: boolean;
            size: number;
        }>,
    ): Promise<AegisOneOsTrashEntry[]> => {
        const res = await api.post<ApiResponse<{ entries: AegisOneOsTrashEntry[] }>>('/user/aegisoneos/trash', {
            entries,
        });
        return res.data.data.entries ?? [];
    },

    forgetTrash: async (ids: string[]): Promise<number> => {
        const res = await api.post<ApiResponse<{ deleted: number }>>('/user/aegisoneos/trash/forget', { ids });
        return res.data.data.deleted ?? 0;
    },
};

export default aegisoneOsApi;
