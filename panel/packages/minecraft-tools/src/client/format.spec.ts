import { describe, expect, it } from 'vitest';
import { formatBytes, titleCase } from './format';

describe('Minecraft Tools formatting', () => {
    it('formats byte sizes without inventing a value for missing metadata', () => {
        expect(formatBytes(null)).toBe('Unknown size');
        expect(formatBytes(512)).toBe('512 B');
        expect(formatBytes(1024)).toBe('1.00 KB');
        expect(formatBytes(1024 * 1024)).toBe('1.00 MB');
    });

    it('normalizes provider and status labels', () => {
        expect(titleCase('neoforge')).toBe('Neoforge');
        expect(titleCase('in-progress')).toBe('In Progress');
    });
});
