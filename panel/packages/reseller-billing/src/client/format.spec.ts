import { describe, expect, it } from 'vitest';
import { parseList, parseNodeList, usagePercent, usageTone } from './format';

describe('reseller pool formatting', () => {
    it('treats zero pool quotas as unlimited', () => {
        expect(usagePercent(100, 0)).toBeNull();
        expect(usageTone(null)).toBe('neutral');
    });

    it('caps finite bars and marks critical usage', () => {
        expect(usagePercent(50, 100)).toBe(50);
        expect(usagePercent(150, 100)).toBe(100);
        expect(usageTone(95)).toBe('danger');
    });

    it('parses deployment restrictions without dropping values', () => {
        expect(parseList('minecraft, java')).toEqual(['minecraft', 'java']);
        expect(parseNodeList('1, 2,3')).toEqual([1, 2, 3]);
    });
});
