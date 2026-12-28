import type { OperationStatus } from '../types';
import { titleCase } from '../format';

export default function StatusBadge({ status }: { status: OperationStatus }) {
    let tone = '';

    switch (status) {
        case 'completed':
            tone = 'success';
            break;
        case 'failed':
            tone = 'danger';
            break;
        case 'cancelled':
            tone = 'warning';
            break;
        case 'pending':
        case 'starting':
        case 'running':
            break;
    }

    return (
        <span className={`minecraft-tools__badge${tone ? ` minecraft-tools__badge--${tone}` : ''}`}>
            {titleCase(status)}
        </span>
    );
}
