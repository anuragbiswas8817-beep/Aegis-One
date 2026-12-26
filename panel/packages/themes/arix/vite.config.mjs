import { fileURLToPath } from 'node:url';
import tailwind from '@tailwindcss/postcss';
import { defineThemeConfig } from '../../sdk/vite.mjs';

const config = defineThemeConfig({ entry: 'src/theme.tsx', stylesheet: 'src/theme.css' });

export default {
    ...config,
    publicDir: 'assets',
    cacheDir: fileURLToPath(new URL('./node_modules/.vite', import.meta.url)),
    css: { postcss: { plugins: [tailwind()] } },
};
