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

import {
    FolderOpen,
    SquareTerminal,
    Braces,
    ServerCog,
    Gauge,
    ListTree,
    DatabaseZap,
    NotebookPen,
    SlidersHorizontal,
    ArchiveRestore,
    CalendarRange,
    Network,
    ArrowUpDown,
    Calculator,
    Trash,
    Cable,
    UsersRound,
    Rocket,
    Sparkles,
    PackageCheck,
    Server as ServerIcon,
    type LucideIcon,
} from 'lucide-react';
import type { OsAppId } from './types';

export interface OsAppDefinition {
    id: OsAppId;
    /** Translation key of the app name. */
    nameKey: string;
    icon: LucideIcon;
    /** Works on one server at a time (shows a server picker until one is chosen). */
    serverScoped: boolean;
    /** Server permission needed for a server to be offered in this app's picker. */
    serverPermission?: string;
    defaultSize: { w: number; h: number };
    minSize: { w: number; h: number };
    /** Only one window of this app (focus it instead of opening another). */
    singleton?: boolean;
}

export const OS_APPS: Record<OsAppId, OsAppDefinition> = {
    finder: {
        id: 'finder',
        nameKey: 'aegisoneos.apps.finder',
        icon: FolderOpen,
        serverScoped: true,
        serverPermission: 'file.read',
        defaultSize: { w: 900, h: 560 },
        minSize: { w: 520, h: 320 },
    },
    terminal: {
        id: 'terminal',
        nameKey: 'aegisoneos.apps.terminal',
        icon: SquareTerminal,
        serverScoped: false,
        defaultSize: { w: 900, h: 580 },
        minSize: { w: 520, h: 360 },
    },
    editor: {
        id: 'editor',
        nameKey: 'aegisoneos.apps.editor',
        icon: Braces,
        serverScoped: false,
        defaultSize: { w: 1000, h: 640 },
        minSize: { w: 520, h: 320 },
    },
    servers: {
        id: 'servers',
        nameKey: 'aegisoneos.apps.servers',
        icon: ServerCog,
        serverScoped: false,
        defaultSize: { w: 940, h: 560 },
        minSize: { w: 560, h: 320 },
        singleton: true,
    },
    monitor: {
        id: 'monitor',
        nameKey: 'aegisoneos.apps.monitor',
        icon: Gauge,
        serverScoped: false,
        defaultSize: { w: 900, h: 560 },
        minSize: { w: 560, h: 320 },
        singleton: true,
    },
    logs: {
        id: 'logs',
        nameKey: 'aegisoneos.apps.logs',
        icon: ListTree,
        serverScoped: true,
        serverPermission: 'activity.read',
        defaultSize: { w: 880, h: 560 },
        minSize: { w: 480, h: 300 },
    },
    databases: {
        id: 'databases',
        nameKey: 'aegisoneos.apps.databases',
        icon: DatabaseZap,
        serverScoped: true,
        serverPermission: 'database.read',
        defaultSize: { w: 940, h: 600 },
        minSize: { w: 560, h: 340 },
    },
    notes: {
        id: 'notes',
        nameKey: 'aegisoneos.apps.notes',
        icon: NotebookPen,
        serverScoped: false,
        defaultSize: { w: 820, h: 540 },
        minSize: { w: 460, h: 300 },
        singleton: true,
    },
    settings: {
        id: 'settings',
        nameKey: 'aegisoneos.apps.settings',
        icon: SlidersHorizontal,
        serverScoped: false,
        defaultSize: { w: 760, h: 540 },
        minSize: { w: 520, h: 360 },
        singleton: true,
    },
    backups: {
        id: 'backups',
        nameKey: 'aegisoneos.apps.backups',
        icon: ArchiveRestore,
        serverScoped: true,
        serverPermission: 'backup.read',
        defaultSize: { w: 820, h: 520 },
        minSize: { w: 480, h: 300 },
    },
    schedules: {
        id: 'schedules',
        nameKey: 'aegisoneos.apps.schedules',
        icon: CalendarRange,
        serverScoped: true,
        serverPermission: 'schedule.read',
        defaultSize: { w: 820, h: 520 },
        minSize: { w: 480, h: 300 },
    },
    network: {
        id: 'network',
        nameKey: 'aegisoneos.apps.network',
        icon: Network,
        serverScoped: true,
        serverPermission: 'allocation.read',
        defaultSize: { w: 760, h: 480 },
        minSize: { w: 460, h: 300 },
    },
    transfers: {
        id: 'transfers',
        nameKey: 'aegisoneos.apps.transfers',
        icon: ArrowUpDown,
        serverScoped: false,
        defaultSize: { w: 680, h: 460 },
        minSize: { w: 420, h: 280 },
        singleton: true,
    },
    calculator: {
        id: 'calculator',
        nameKey: 'aegisoneos.apps.calculator',
        icon: Calculator,
        serverScoped: false,
        defaultSize: { w: 320, h: 460 },
        minSize: { w: 280, h: 400 },
        singleton: true,
    },
    trash: {
        id: 'trash',
        nameKey: 'aegisoneos.apps.trash',
        icon: Trash,
        serverScoped: false,
        defaultSize: { w: 560, h: 420 },
        minSize: { w: 360, h: 280 },
        singleton: true,
    },
    connection: {
        id: 'connection',
        nameKey: 'aegisoneos.apps.connection',
        icon: Cable,
        serverScoped: true,
        serverPermission: 'file.sftp',
        defaultSize: { w: 520, h: 420 },
        minSize: { w: 360, h: 300 },
    },
    subusers: {
        id: 'subusers',
        nameKey: 'aegisoneos.apps.subusers',
        icon: UsersRound,
        serverScoped: true,
        serverPermission: 'user.read',
        defaultSize: { w: 820, h: 520 },
        minSize: { w: 480, h: 320 },
    },
    startup: {
        id: 'startup',
        nameKey: 'aegisoneos.apps.startup',
        icon: Rocket,
        serverScoped: true,
        serverPermission: 'startup.read',
        defaultSize: { w: 760, h: 560 },
        minSize: { w: 480, h: 360 },
    },
    spells: {
        id: 'spells',
        nameKey: 'aegisoneos.apps.spells',
        icon: Sparkles,
        serverScoped: false,
        defaultSize: { w: 900, h: 600 },
        minSize: { w: 560, h: 360 },
        singleton: true,
    },
    archive: {
        id: 'archive',
        nameKey: 'aegisoneos.apps.archive',
        icon: PackageCheck,
        serverScoped: true,
        serverPermission: 'file.archive',
        defaultSize: { w: 720, h: 480 },
        minSize: { w: 420, h: 300 },
    },
    server: {
        id: 'server',
        nameKey: 'aegisoneos.apps.server',
        icon: ServerIcon,
        serverScoped: true,
        defaultSize: { w: 1100, h: 700 },
        minSize: { w: 720, h: 460 },
    },
};

export const OS_APP_IDS = Object.keys(OS_APPS) as OsAppId[];

export function isOsAppId(value: unknown): value is OsAppId {
    return typeof value === 'string' && value in OS_APPS;
}
