/**
 * "@aegisone/sdk/api" is provided BY THE PANEL at runtime through its import
 * map. Extension bundles must treat it as external (the vite preset does this).
 */
throw new Error(
    '@aegisone/sdk/api is resolved at runtime by the panel import map. ' +
        'Build your extension with the preset from "@aegisone/sdk/vite" so the SDK API runtime stays external.'
);
