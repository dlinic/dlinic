import { describe, expect, it } from 'vitest';
import { resolveSameOriginApiUrl } from '../../../resources/js/mobile/services/apiService.js';

describe('mobile API same-origin policy', () => {
    const origin = 'https://clinic.example.test';

    it('resolves relative API routes against the current trusted backend', () => {
        expect(resolveSameOriginApiUrl('/v1/appointments', origin))
            .toBe('https://clinic.example.test/api/v1/appointments');
    });

    it('allows an absolute URL only when it has the exact same origin', () => {
        expect(resolveSameOriginApiUrl('https://clinic.example.test/api/v1/profile', origin))
            .toBe('https://clinic.example.test/api/v1/profile');
    });

    it.each([
        'https://attacker.example/collect',
        'http://clinic.example.test/api/v1/profile',
        '//attacker.example/collect',
    ])('rejects an API destination outside the current origin: %s', (endpoint) => {
        expect(() => resolveSameOriginApiUrl(endpoint, origin))
            .toThrow('Cross-origin API requests are not allowed.');
    });
});
