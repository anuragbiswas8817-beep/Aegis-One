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

import { filesApi } from '@/lib/files-api';
import { restoreAegisOneOsTrash } from '@/lib/aegisoneos-trash';
import type { AegisOneOsTrashEntry } from '@/lib/aegisoneos-api';
import { joinPath, normalizeDir } from '@/components/aegisoneos/utils';

const MAX_UNDO = 20;

export type AegisOneOsUndoOp =
    | {
          kind: 'delete';
          label: string;
          entries: AegisOneOsTrashEntry[];
          serverUuid: string;
          dirs: string[];
      }
    | {
          kind: 'rename';
          label: string;
          serverUuid: string;
          dir: string;
          from: string;
          to: string;
      }
    | {
          kind: 'move';
          label: string;
          serverUuid: string;
          fromDir: string;
          toDir: string;
          names: string[];
      };

type UndoListener = () => void;

const stack: AegisOneOsUndoOp[] = [];
const listeners = new Set<UndoListener>();

function notify() {
    listeners.forEach((l) => l());
}

export function subscribeAegisOneOsUndo(listener: UndoListener): () => void {
    listeners.add(listener);
    return () => listeners.delete(listener);
}

export function canAegisOneOsUndo(): boolean {
    return stack.length > 0;
}

export function peekAegisOneOsUndo(): AegisOneOsUndoOp | null {
    return stack[stack.length - 1] ?? null;
}

export function pushAegisOneOsUndo(op: AegisOneOsUndoOp): void {
    stack.push(op);
    if (stack.length > MAX_UNDO) stack.shift();
    notify();
}

export async function performAegisOneOsUndo(): Promise<AegisOneOsUndoOp | null> {
    const op = stack.pop() ?? null;
    notify();
    if (!op) return null;

    if (op.kind === 'delete') {
        await restoreAegisOneOsTrash(op.entries);
        return op;
    }
    if (op.kind === 'rename') {
        await filesApi.renameFile(op.serverUuid, op.dir, [{ from: op.to, to: op.from }]);
        return op;
    }
    // move
    const fromDir = normalizeDir(op.toDir);
    const toDir = normalizeDir(op.fromDir);
    await filesApi.moveFile(
        op.serverUuid,
        '/',
        op.names.map((n) => ({ from: joinPath(fromDir, n), to: joinPath(toDir, n) })),
    );
    return op;
}

export function undoRefreshDirs(op: AegisOneOsUndoOp): { serverUuid: string; dirs: string[] } {
    if (op.kind === 'delete') {
        return { serverUuid: op.serverUuid, dirs: op.dirs };
    }
    if (op.kind === 'rename') {
        return { serverUuid: op.serverUuid, dirs: [op.dir] };
    }
    return { serverUuid: op.serverUuid, dirs: [op.fromDir, op.toDir] };
}
