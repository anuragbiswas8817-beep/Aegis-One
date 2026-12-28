import { defineConfig } from 'vitest/config';
import { aegisoneTestAliases, aegisoneTestSetup } from '../sdk/vitest.mjs';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    resolve: {
        alias: aegisoneTestAliases(),
    },
    test: {
        name: 'hello-world',
        environment: 'jsdom',
        setupFiles: [aegisoneTestSetup],
        include: ['src/**/*.spec.{ts,tsx}'],
        clearMocks: true,
        restoreMocks: true,
    },
});
