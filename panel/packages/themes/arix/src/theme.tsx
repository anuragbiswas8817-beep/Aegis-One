import { defineTheme, lazyView } from '@aegisone/sdk/theme';
import { arixSkins } from './skins';
import AuthLayout from './views/AuthLayout';

const serverPages = () => import('./views/ServerPages');

export default defineTheme({
    ui: arixSkins,
    views: {
        // Keep the sign-in shell synchronous; the other Arix views load on demand.
        'layout.auth': AuthLayout,
        'layout.app': lazyView(() => import('./views/AppShell')),
        'layout.server': lazyView(() => import('./views/ServerLayout')),
        'dashboard.serverCard': lazyView(() => import('./views/ServerCard')),
        'dashboard.serverList': lazyView(() => import('./views/ServerList')),
        'server.power': lazyView(() => import('./views/Power')),
        'server.stats': lazyView(() => import('./views/Stats')),
        'server.terminal': lazyView(() => import('./views/Terminal')),
        'page.server.console': lazyView(() => import('./views/ConsolePage')),
        'server.conflict': lazyView(serverPages, 'Conflict'),
        'page.server.activity': lazyView(serverPages, 'Activity'),
        'page.server.schedules': lazyView(serverPages, 'Schedules'),
        'page.server.schedules.detail': lazyView(serverPages, 'ScheduleDetail'),
        'page.server.users': lazyView(serverPages, 'Users'),
        'page.server.users.create': lazyView(serverPages, 'CreateSubuser'),
        'page.server.backups': lazyView(serverPages, 'Backups'),
        'page.server.settings': lazyView(serverPages, 'Settings'),
        'page.server.files': lazyView(serverPages, 'Files'),
        'page.server.files.editor': lazyView(serverPages, 'FileEditor'),
        'page.server.databases': lazyView(serverPages, 'Databases'),
        'page.server.network': lazyView(serverPages, 'Network'),
        'page.server.startup': lazyView(serverPages, 'Startup'),
    },
});
