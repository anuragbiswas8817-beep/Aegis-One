import './styles.css';
import { defineAegisOneExtension } from '@aegisone/sdk';

export default defineAegisOneExtension({
    setup({ screens }) {
        screens.register('minecraft-tools', () => import('./screens/OverviewScreen'));
    },
});
