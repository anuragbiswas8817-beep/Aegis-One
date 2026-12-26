import { afterEach, beforeAll, expect, test } from 'vitest';
import { screen } from '@testing-library/react';
import { Button } from '@aegisone/sdk';
import { preloadTheme, renderView, renderWithTheme, type RenderedView } from '@aegisone/sdk/testing';
import theme from './theme';

const themes = [theme];
let rendered: RenderedView | undefined;

beforeAll(() => preloadTheme(themes));
afterEach(() => rendered?.unmount());

test('keeps the SDK skin contract and draws Arix buttons', () => {
    rendered = renderWithTheme(<Button>Save</Button>, { themes });

    const button = rendered.container.querySelector('button');

    expect(button?.className).toContain('rounded-lg');
    expect(button?.dataset).toMatchObject({ ui: 'button', part: 'root' });
});

test('draws the Arix sign-in artwork over the classic auth layout', () => {
    rendered = renderView('layout.auth', { themes, fixture: 'default' });

    expect(rendered.container.querySelector('.arix-auth')).not.toBeNull();
    expect(screen.getByRole('heading', { name: 'AegisOne' })).not.toBeNull();
    expect(rendered.container.querySelector('main#main')).not.toBeNull();
});

test('puts the existing app links in the Arix sidebar beside main', () => {
    rendered = renderView('layout.app', { themes, fixture: 'admin' });

    const navigation = screen.getByRole('navigation', { name: 'Main' });

    expect(navigation.closest('aside')).not.toBeNull();
    expect(navigation.textContent).toContain('Dashboard');
    expect(navigation.textContent).toContain('Admin');
    expect(rendered.container.querySelector('main#main')).not.toBeNull();
});

test('renders the Arix server card over the classic card fixtures', () => {
    rendered = renderView('dashboard.serverCard', { themes, fixture: 'running' });

    expect(screen.getByRole('link', { name: /Manage server/ }).getAttribute('href')).toBe('/server/test-server');
    expect(rendered.container.querySelector('.arix-server-card')).not.toBeNull();
});
