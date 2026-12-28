import { describe, expect, it } from 'vitest';
import { minecraftToolsUrl } from './api';

describe('Minecraft Tools API URLs', () => {
    it('keeps the server-scoped extension prefix and encodes the server identifier', () => {
        expect(minecraftToolsUrl('server/id', '/context')).toBe(
            '/api/client/servers/server%2Fid/extensions/minecraft-tools/context'
        );
    });
});
