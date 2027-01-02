/*
This file is part of AegisOne.

Copyright (C) 2025 AegisOne
Copyright (C) 2025 AegisOne Contributors
Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published
by the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

See the GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

/**
 * Resolve a configured panel logo setting to a URL that actually loads.
 *
 * Settings can contain three broken shapes seen in the wild:
 * - the seeded placeholder avatar (https://github.com/aegisone-com.png, 404),
 *   which is non-empty and therefore shadowed the bundled fallback;
 * - absolute URLs built from a private APP_URL (upload-image returned
 *   APP_URL + '/attachments/settings/...'), unreachable/mixed-content when
 *   the panel is browsed via its public domain - keep only the path;
 * - bare relative values ("logo.png") that resolve against nested routes.
 */
const BROKEN_PLACEHOLDER_LOGOS = new Set([
    'https://github.com/aegisone-com.png',
    'http://github.com/aegisone-com.png',
]);

export function resolveLogoUrl(value?: string | null, fallback = '/assets/logo.png'): string {
    const url = value?.trim() || '';
    if (!url || BROKEN_PLACEHOLDER_LOGOS.has(url.toLowerCase())) {
        return fallback;
    }
    if (url.startsWith('data:') || url.startsWith('blob:') || url.startsWith('//')) {
        return url;
    }
    if (/^https?:\/\//i.test(url)) {
        try {
            const parsed = new URL(url);
            if (parsed.pathname.startsWith('/attachments/')) {
                return parsed.pathname + parsed.search;
            }
        } catch {
            return fallback;
        }
        return url;
    }
    return url.startsWith('/') ? url : `/${url}`;
}
