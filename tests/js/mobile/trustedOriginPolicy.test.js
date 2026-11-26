import { createRequire } from 'node:module';
import { describe, expect, it } from 'vitest';

const require = createRequire(import.meta.url);
const { isTrustedRequestUrl, parseTrustedOrigin, resolveTrustedUrl } = require('../../../scripts/trusted-origin-policy.cjs');

describe('trusted Android release origin policy', () => {
    it('normalizes a public HTTPS origin and rejects non-origin URL components', () => {
        expect(parseTrustedOrigin('https://clinic.example.test')).toBe('https://clinic.example.test');
        expect(() => parseTrustedOrigin('https://clinic.example.test/path')).toThrow();
        expect(() => parseTrustedOrigin('https://user:pass@clinic.example.test')).toThrow();
        expect(() => parseTrustedOrigin('https://clinic.example.test/?token=not-allowed')).toThrow();
    });

    it.each([
        'http://clinic.example.test',
        'http://127.0.0.1:8010',
        'https://127.2.3.4',
        'https://0.0.0.0',
        'https://localhost',
        'https://preview.localhost',
        'https://[::1]',
        'not a URL',
        '',
    ])('rejects an unsafe or missing trusted origin: %s', origin => {
        expect(() => parseTrustedOrigin(origin)).toThrow();
    });

    it('allows only HTTPS requests to the exact pinned origin', () => {
        const trusted = parseTrustedOrigin('https://clinic.example.test');
        expect(isTrustedRequestUrl('https://clinic.example.test/api/v1/patient/me', trusted)).toBe(true);
        expect(isTrustedRequestUrl('https://attacker.example.test/api/v1/patient/me', trusted)).toBe(false);
        expect(isTrustedRequestUrl('http://clinic.example.test/api/v1/patient/me', trusted)).toBe(false);
        expect(isTrustedRequestUrl('data:text/plain,hello', trusted)).toBe(false);
    });

    it('resolves account and expiry routes on the pinned origin only', () => {
        const trusted = parseTrustedOrigin('https://clinic.example.test');
        expect(resolveTrustedUrl('/mobile/active-doctor?clinic_id=7', trusted))
            .toBe('https://clinic.example.test/mobile/active-doctor?clinic_id=7');
        expect(() => resolveTrustedUrl('//attacker.example.test/mobile/login', trusted)).toThrow();
        expect(() => resolveTrustedUrl('https://attacker.example.test/mobile/login', trusted)).toThrow();
    });
});
