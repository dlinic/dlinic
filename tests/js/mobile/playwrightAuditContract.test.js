import { describe, expect, it } from 'vitest';
import auditRunner from '../../playwright_audit.cjs';

const { identityMatchesAccount } = auditRunner;

describe('Playwright release audit identity contract', () => {
    it('accepts the fields returned by the server identity verifier', () => {
        expect(identityMatchesAccount({
            roleMatches: true,
            phoneMatches: true,
            clinicIdMatches: true,
        })).toBe(true);
    });

    it('rejects a mismatched role, phone, or clinic independently', () => {
        const passingProfile = { roleMatches: true, phoneMatches: true, clinicIdMatches: true };

        for (const field of Object.keys(passingProfile)) {
            expect(identityMatchesAccount({ ...passingProfile, [field]: false })).toBe(false);
        }
    });

    it('does not accept the unrelated property names previously used by the runner', () => {
        expect(identityMatchesAccount({
            authenticatedActorMatchesAccount: true,
            clinicScopeMatches: true,
        })).toBe(false);
    });
});
