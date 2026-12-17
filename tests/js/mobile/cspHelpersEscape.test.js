import { describe, it, expect, beforeAll } from 'vitest';

let helpers;

beforeAll(async () => {
    globalThis.window = globalThis.window || globalThis;
    helpers = (await import('../../../resources/js/csp-helpers.js')).default;
});

describe('dlEsc', () => {
    it('turns markup in names and messages into plain text', () => {
        expect(helpers.dlEsc('<img src=x onerror=alert(1)>')).toBe('&lt;img src=x onerror=alert(1)&gt;');
        expect(helpers.dlEsc(`"a" & 'b' \``)).toBe('&quot;a&quot; &amp; &#39;b&#39; &#96;');
        expect(helpers.dlEsc(null)).toBe('');
        expect(helpers.dlEsc(12)).toBe('12');
    });
});

describe('dlSafeUrl', () => {
    it('keeps http(s) links and drops script links', () => {
        expect(helpers.dlSafeUrl('https://maps.google.com/?q=1')).toBe('https://maps.google.com/?q=1');
        expect(helpers.dlSafeUrl('javascript:alert(1)')).toBe('');
        expect(helpers.dlSafeUrl(' JaVaScRiPt:alert(1)')).toBe('');
        expect(helpers.dlSafeUrl('data:text/html,x')).toBe('');
    });
});
