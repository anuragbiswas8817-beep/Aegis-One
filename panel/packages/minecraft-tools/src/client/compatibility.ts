import type { MinecraftContext } from './types';

function allowedLoaders(provider: string): readonly string[] | null {
    switch (provider) {
        case 'curseforge':
            return ['forge', 'fabric', 'quilt', 'neoforge'];
        case 'hangar':
            return ['paper', 'waterfall', 'velocity'];
        case 'spiget':
            return ['paper', 'spigot', 'bukkit'];
        default:
            return null;
    }
}

function matchPlatform(software: string | undefined): string {
    if (software === 'paper') {
        return 'paper';
    }

    if (software === 'velocity') {
        return 'velocity';
    }

    if (software === 'bungee' || software === 'waterfall') {
        return 'waterfall';
    }

    return '';
}

export function isJavaContext(context: MinecraftContext | undefined): context is MinecraftContext {
    if (!context?.detected || context.edition !== 'java') {
        return false;
    }

    return context.software !== 'unknown';
}

/** Mirrors the backend's conservative provider/loader boundary for the browser. */
export function providerSupportsContext(provider: string, context: MinecraftContext | undefined): boolean {
    if (!isJavaContext(context)) {
        return false;
    }

    const allowed = allowedLoaders(provider);

    if (allowed === null) {
        return true;
    }

    const loader = context.loader === 'bungee' ? 'waterfall' : context.loader;

    return loader !== null && allowed.includes(loader);
}

export function defaultPlatform(context: MinecraftContext | undefined): string {
    return matchPlatform(context?.software);
}

export function defaultDirectory(context: MinecraftContext | undefined): '/plugins' | '/mods' {
    return ['forge', 'fabric', 'quilt', 'neoforge'].includes(context?.software ?? '') ? '/mods' : '/plugins';
}
