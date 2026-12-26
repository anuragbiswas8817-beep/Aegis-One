import { defineTheme, lazyView } from '@aegisone/sdk/theme';
import { arixSkins } from './skins';
import AuthLayout from './views/AuthLayout';

export default defineTheme({
    ui: arixSkins,
    views: {
        // Keep the sign-in shell synchronous; the other Arix views load on demand.
        'layout.auth': AuthLayout,
        'layout.app': lazyView(() => import('./views/AppShell')),
        'dashboard.serverCard': lazyView(() => import('./views/ServerCard')),
        'server.stats': lazyView(() => import('./views/Stats')),
    },
});
