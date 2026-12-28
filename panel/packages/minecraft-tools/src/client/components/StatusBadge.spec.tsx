import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import StatusBadge from './StatusBadge';

describe('StatusBadge', () => {
    it('renders a readable terminal state', () => {
        const markup = renderToStaticMarkup(<StatusBadge status='completed' />);

        expect(markup).toContain('Completed');
        expect(markup).toContain('minecraft-tools__badge--success');
    });

    it('renders the queued starting state', () => {
        const markup = renderToStaticMarkup(<StatusBadge status='starting' />);

        expect(markup).toContain('Starting');
    });
});
