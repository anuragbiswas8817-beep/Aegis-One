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

import type { TrashEntry } from '@/lib/files-api';
import type { FileObject } from '@/types/server';

/** Internal trash folder on the server (hidden from file manager listings). */
export const AEGISONE_TRASH_DIR = '.aegisone-trash';

/** AegisOneOS staging trash (DB-tracked restore when Wings trash is disabled). */
export const AEGISONEOS_TRASH_DIR = '.aegisoneos-trash';

/** Database dump folder managed via Backups → Database dumps (hidden from file manager). */
export const DATABASE_BACKUPS_DIR = '.aegisone-database-backups';

/** Legacy dump folder name (still hidden if leftover dumps exist). */
export const LEGACY_DATABASE_BACKUPS_DIR = 'database-backups';

/** Panel metadata pack folder written before full Wings backups (hidden from file manager). */
export const AEGISONE_BACKUP_META_DIR = '.aegisone-backup';

export type TrashFolderStats = {
    totalSize: number;
    lastModified: string | null;
    itemCount: number;
};

export function isTrashShortcut(file: Pick<FileObject, 'isTrashShortcut'>): boolean {
    return file.isTrashShortcut === true;
}

export function trashStatsFromList(data: { entries: TrashEntry[]; total_size: number }): TrashFolderStats {
    let lastModified: string | null = null;
    for (const entry of data.entries) {
        if (!entry.deleted_at) continue;
        if (!lastModified || entry.deleted_at > lastModified) {
            lastModified = entry.deleted_at;
        }
    }
    return {
        totalSize: data.total_size ?? 0,
        lastModified,
        itemCount: data.entries?.length ?? 0,
    };
}

/** Synthetic folder row shown at the top of the file list when trash is enabled. */
export function createTrashFolderEntry(stats?: TrashFolderStats): FileObject {
    const modified = stats?.lastModified ?? '';
    const totalSize = stats?.totalSize ?? 0;
    return {
        name: AEGISONE_TRASH_DIR,
        mode: 'drwxr-xr-x',
        mode_bits: '755',
        size: totalSize,
        directory_size: totalSize,
        isFile: false,
        symlink: false,
        mimetype: 'inode/directory',
        created_at: modified,
        modified_at: modified,
        directory: true,
        file: false,
        isTrashShortcut: true,
        trashItemCount: stats?.itemCount ?? 0,
    };
}

function normalizeEntryPath(name: string): string {
    return name.replace(/\\/g, '/').replace(/^\/+/, '');
}

export function isAegisOneTrashEntry(name: string): boolean {
    const n = normalizeEntryPath(name);
    return (
        n === AEGISONE_TRASH_DIR ||
        n.startsWith(`${AEGISONE_TRASH_DIR}/`) ||
        n === AEGISONEOS_TRASH_DIR ||
        n.startsWith(`${AEGISONEOS_TRASH_DIR}/`)
    );
}

export function isDatabaseBackupsEntry(name: string): boolean {
    const n = normalizeEntryPath(name);
    return (
        n === DATABASE_BACKUPS_DIR ||
        n.startsWith(`${DATABASE_BACKUPS_DIR}/`) ||
        n === LEGACY_DATABASE_BACKUPS_DIR ||
        n.startsWith(`${LEGACY_DATABASE_BACKUPS_DIR}/`)
    );
}

export function isAegisOneBackupMetaEntry(name: string): boolean {
    const n = normalizeEntryPath(name);
    return n === AEGISONE_BACKUP_META_DIR || n.startsWith(`${AEGISONE_BACKUP_META_DIR}/`);
}

/** Paths that should not appear or be navigable in the file manager UI. */
export function isHiddenServerEntry(name: string): boolean {
    return isAegisOneTrashEntry(name) || isDatabaseBackupsEntry(name) || isAegisOneBackupMetaEntry(name);
}

export function filterAegisOneTrashFiles<T extends { name: string }>(files: T[]): T[] {
    return files.filter((f) => !isHiddenServerEntry(f.name));
}

export function filterAegisOneTrashNames(names: string[]): string[] {
    return names.filter((n) => !isHiddenServerEntry(n));
}

export function filterSelectableFiles<T extends Pick<FileObject, 'isTrashShortcut'>>(files: T[]): T[] {
    return files.filter((f) => !isTrashShortcut(f));
}
