import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'vite';
import tailwind from '@tailwindcss/postcss';
import { defineThemeConfig } from '../packages/sdk/vite.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const themes = resolve(root, 'packages/themes');
const publishedRoot = resolve(root, 'public/assets/extensions');

/** Build each first-party theme with the same SDK preset as an installed theme. */
export async function buildBundledThemes() {
    if (!existsSync(themes)) return;

    for (const directory of readdirSync(themes, { withFileTypes: true })) {
        if (!directory.isDirectory()) continue;
        const packageDirectory = resolve(themes, directory.name);
        const manifestFile = resolve(packageDirectory, 'extension.json');
        if (!existsSync(manifestFile)) continue;

        const manifest = JSON.parse(readFileSync(manifestFile, 'utf8'));
        if (manifest.type !== 'theme') {
            throw new Error(`${directory.name}: bundled packages must have "type": "theme".`);
        }
        if (!/^[a-z][a-z0-9-]{0,47}$/.test(manifest.id) || manifest.id !== directory.name) {
            throw new Error(`${directory.name}: the package directory must match its theme id.`);
        }

        const entry = existsSync(resolve(packageDirectory, 'src/theme.tsx')) ? 'src/theme.tsx' : undefined;
        const stylesheet = existsSync(resolve(packageDirectory, 'src/theme.css')) ? 'src/theme.css' : undefined;
        const dist = resolve(packageDirectory, 'dist');
        const preset = defineThemeConfig({ entry, stylesheet });

        await build({
            ...preset,
            root: packageDirectory,
            configFile: false,
            publicDir: resolve(packageDirectory, 'assets'),
            cacheDir: resolve(packageDirectory, 'node_modules/.vite'),
            css: { postcss: { plugins: [tailwind()] } },
            build: { ...preset.build, outDir: dist },
        });

        // Only replace this theme's published directory. Other installed extensions and
        // the panel's own manifest and runtime chunks are left untouched.
        const published = resolve(publishedRoot, manifest.id);
        rmSync(published, { recursive: true, force: true });
        mkdirSync(published, { recursive: true });
        cpSync(dist, published, { recursive: true });
        console.log(`Published bundled theme ${manifest.id} to public/assets/extensions/${manifest.id}`);
    }
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    await buildBundledThemes();
}
