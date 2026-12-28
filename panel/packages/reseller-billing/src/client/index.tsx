import './styles.css';
import { defineAegisOneExtension } from '@aegisone/sdk';

export default defineAegisOneExtension({
    setup({ screens }) {
        screens.register('resellers', () => import('./screens/ResellersScreen'));
        screens.register('resellers-create', () => import('./screens/ResellerFormScreen'));
        screens.register('resellers-edit', () => import('./screens/ResellerFormScreen'));
    },
});
