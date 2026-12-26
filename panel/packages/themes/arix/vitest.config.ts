import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';
import { aegisoneTestAliases } from '../../sdk/vitest.mjs';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    resolve: { alias: aegisoneTestAliases({ root: fileURLToPath(new URL('../../../', import.meta.url)) }) },
    test: {
        name: 'arix-theme',
        environment: 'jsdom',
        setupFiles: ['./vitest-setup.mjs'],
        include: ['src/**/*.spec.{ts,tsx}'],
    },
});
