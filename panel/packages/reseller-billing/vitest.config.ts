import { defineConfig } from 'vitest/config';
import { aegisoneTestAliases, aegisoneTestDirectory, aegisoneTestSetup } from '@aegisone/sdk/vitest';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    server: { fs: { allow: [process.cwd(), aegisoneTestDirectory] } },
    resolve: { alias: aegisoneTestAliases() },
    test: {
        name: 'reseller-billing',
        environment: 'jsdom',
        setupFiles: [aegisoneTestSetup],
        include: ['src/**/*.spec.{ts,tsx}'],
        clearMocks: true,
        restoreMocks: true,
    },
});
