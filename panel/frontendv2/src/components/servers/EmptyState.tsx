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

import { Server } from 'lucide-react';
import { EmptyState as AegisOneEmptyState } from '@/components/aegisoneui/EmptyState';

interface EmptyStateProps {
    searchQuery: string;
    t: (key: string) => string;
}

export function EmptyState({ searchQuery, t }: EmptyStateProps) {
    return (
        <AegisOneEmptyState
            icon={Server}
            title={t('servers.noServersFound')}
            description={searchQuery ? t('servers.adjustFilters') : t('servers.getStarted')}
        />
    );
}
