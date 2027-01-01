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

'use client';

import { useEffect, useMemo } from 'react';
import { Expand, Shrink, X } from 'lucide-react';
import { useTranslation } from '@/contexts/TranslationContext';
import { isMacPlatform, keyboardLockSupported, toggleImmersiveWithFeedback, useImmersiveState } from './immersive';

type Row = { keys: string[][]; label: string };

export function ShortcutsOverlay({ open, onClose }: { open: boolean; onClose: () => void }) {
    const { t } = useTranslation();
    const immersiveState = useImmersiveState();
    const immersive = immersiveState !== 'off';
    const mod = useMemo(() => (isMacPlatform() ? '⌘' : 'Win'), []);
    const alt = useMemo(() => (isMacPlatform() ? '⌥' : 'Alt'), []);

    useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [open, onClose]);

    if (!open) return null;

    const groups: { title: string; rows: Row[] }[] = [
        {
            title: t('aegisoneos.keys.group_windows'),
            rows: [
                {
                    keys: [
                        [alt, 'Tab'],
                        [alt, '`'],
                    ],
                    label: t('aegisoneos.keys.switch_windows'),
                },
                {
                    keys: [
                        [mod, '←'],
                        [mod, '→'],
                    ],
                    label: t('aegisoneos.keys.snap'),
                },
                {
                    keys: [
                        [mod, '↑'],
                        [alt, 'F10'],
                    ],
                    label: t('aegisoneos.keys.maximize'),
                },
                { keys: [[mod, '↓']], label: t('aegisoneos.keys.bottom_half') },
                {
                    keys: [
                        [mod, 'M'],
                        [alt, 'F9'],
                    ],
                    label: t('aegisoneos.keys.minimize'),
                },
                {
                    keys: [
                        [alt, 'F4'],
                        ['Ctrl', 'F4'],
                        [mod, 'W'],
                        ['Ctrl', 'W'],
                    ],
                    label: t('aegisoneos.keys.close'),
                },
                { keys: [[mod, 'Home']], label: t('aegisoneos.keys.minimize_others') },
                { keys: [[mod, 'D']], label: t('aegisoneos.keys.show_desktop') },
            ],
        },
        {
            title: t('aegisoneos.keys.group_desktops'),
            rows: [
                { keys: [[mod, 'Tab'], ['F3']], label: t('aegisoneos.keys.mission') },
                {
                    keys: [
                        ['Ctrl', mod, '←'],
                        ['Ctrl', mod, '→'],
                    ],
                    label: t('aegisoneos.keys.switch_desktop'),
                },
                {
                    keys: [
                        [mod, 'Shift', '←'],
                        [mod, 'Shift', '→'],
                    ],
                    label: t('aegisoneos.keys.move_window'),
                },
                { keys: [['Ctrl', mod, 'D']], label: t('aegisoneos.keys.new_desktop') },
            ],
        },
        {
            title: t('aegisoneos.keys.group_apps'),
            rows: [
                { keys: [[mod]], label: t('aegisoneos.keys.launchpad') },
                { keys: [[mod, '1-9']], label: t('aegisoneos.keys.dock_slot') },
                {
                    keys: [
                        ['Ctrl', 'Space'],
                        [mod, 'S'],
                    ],
                    label: t('aegisoneos.keys.spotlight'),
                },
                { keys: [[mod, 'E']], label: t('aegisoneos.keys.finder') },
                { keys: [[mod, 'N']], label: t('aegisoneos.keys.notifications') },
                { keys: [[mod, ',']], label: t('aegisoneos.keys.settings') },
            ],
        },
        {
            title: t('aegisoneos.keys.group_system'),
            rows: [
                { keys: [['Ctrl', alt, 'F']], label: t('aegisoneos.keys.immersive') },
                {
                    keys: [
                        ['Ctrl', alt, 'L'],
                        [mod, 'L'],
                    ],
                    label: t('aegisoneos.keys.lock'),
                },
                {
                    keys: [
                        [mod, '/'],
                        ['Ctrl', '/'],
                    ],
                    label: t('aegisoneos.keys.cheatsheet'),
                },
            ],
        },
    ];

    return (
        <div className='fos-keys' onClick={onClose}>
            <div
                className='fos-keys-panel'
                role='dialog'
                aria-label={t('aegisoneos.keys.title')}
                onClick={(e) => e.stopPropagation()}
            >
                <header className='fos-keys-header'>
                    <div>
                        <h2>{t('aegisoneos.keys.title')}</h2>
                        <p>{t('aegisoneos.keys.peek_hint', { mod })}</p>
                    </div>
                    <button
                        type='button'
                        className='fos-keys-close'
                        onClick={onClose}
                        aria-label={t('aegisoneos.common.close')}
                    >
                        <X className='h-4 w-4' />
                    </button>
                </header>
                <div className='fos-keys-immersive'>
                    <div>
                        <strong>
                            {t('aegisoneos.immersive.title')} · {t(`aegisoneos.immersive.status_${immersiveState}`)}
                        </strong>
                        <span>
                            {keyboardLockSupported()
                                ? t('aegisoneos.immersive.description')
                                : t('aegisoneos.immersive.description_no_lock')}
                        </span>
                    </div>
                    <button type='button' onClick={() => toggleImmersiveWithFeedback(t)}>
                        {immersive ? <Shrink className='h-3.5 w-3.5' /> : <Expand className='h-3.5 w-3.5' />}
                        {immersive ? t('aegisoneos.immersive.exit') : t('aegisoneos.immersive.enter')}
                    </button>
                </div>
                <div className='fos-keys-grid'>
                    {groups.map((g) => (
                        <section key={g.title} className='fos-keys-group'>
                            <h3>{g.title}</h3>
                            {g.rows.map((row) => (
                                <div key={row.label} className='fos-keys-row'>
                                    <span>{row.label}</span>
                                    <span className='fos-keys-combos'>
                                        {row.keys.map((combo, ci) => (
                                            <span key={ci} className='fos-keys-combo'>
                                                {combo.map((k) => (
                                                    <kbd key={k}>{k}</kbd>
                                                ))}
                                            </span>
                                        ))}
                                    </span>
                                </div>
                            ))}
                        </section>
                    ))}
                </div>
            </div>
        </div>
    );
}
