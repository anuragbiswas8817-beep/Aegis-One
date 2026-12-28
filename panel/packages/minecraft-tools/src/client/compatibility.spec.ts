import { describe, expect, it } from 'vitest';
import { defaultDirectory, defaultPlatform, providerSupportsContext } from './compatibility';
import type { MinecraftContext } from './types';

function context(software: string, loader: string | null = software): MinecraftContext {
    return {
        detected: true,
        edition: 'java',
        software,
        minecraft_version: '1.21.4',
        software_version: '1.0',
        loader,
        build_type: null,
    };
}

describe('Minecraft Tools compatibility', () => {
    it('mirrors the conservative provider loader boundary', () => {
        expect(providerSupportsContext('hangar', context('paper', 'paper'))).toBe(true);
        expect(providerSupportsContext('hangar', context('forge', 'forge'))).toBe(false);
        expect(providerSupportsContext('curseforge', context('neoforge', 'neoforge'))).toBe(true);
        expect(providerSupportsContext('curseforge', context('paper', 'paper'))).toBe(false);
        expect(providerSupportsContext('spiget', context('bungee', 'bungee'))).toBe(false);
    });

    it('normalizes BungeeCord to the Hangar Waterfall platform', () => {
        expect(providerSupportsContext('hangar', context('bungee', 'bungee'))).toBe(true);
        expect(defaultPlatform(context('waterfall', 'waterfall'))).toBe('waterfall');
    });

    it('does not enable downloads for unknown or Bedrock contexts', () => {
        expect(providerSupportsContext('modrinth', context('unknown', null))).toBe(false);
        expect(providerSupportsContext('modrinth', { ...context('paper'), edition: 'bedrock' })).toBe(false);
    });

    it('chooses a conventional initial destination without restricting the user', () => {
        expect(defaultDirectory(context('forge'))).toBe('/mods');
        expect(defaultDirectory(context('paper'))).toBe('/plugins');
    });
});
