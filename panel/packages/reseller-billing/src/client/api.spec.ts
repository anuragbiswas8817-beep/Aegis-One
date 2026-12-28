import { describe, expect, it } from 'vitest';
import { resellerBillingUrl } from './api';

describe('reseller billing API URLs', () => {
    it('uses the extension admin mount and encodes identifiers', () => {
        expect(resellerBillingUrl('/resellers/a/b')).toBe(
            '/api/admin/extensions/reseller-billing/resellers/a/b'
        );
    });
});
