import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { getLocale, getDirection, isRtl, t } from '../../resources/js/mobile/services/i18n.js';

describe('Mobile i18n Service Unit Tests', () => {
    beforeEach(() => {
        global.window = {};
        const store = new Map();
        global.localStorage = {
            getItem: (k) => store.get(k) || null,
            setItem: (k, v) => store.set(k, String(v)),
            removeItem: (k) => store.delete(k),
            clear: () => store.clear(),
        };
        global.document = {
            querySelector: () => null,
            querySelectorAll: () => [],
            getElementById: () => null,
            addEventListener: () => {},
            documentElement: {
                lang: 'ar',
                dir: 'rtl',
            },
        };
    });

    test('getLocale returns window.__locale when defined', () => {
        global.window.__locale = 'en';
        assert.strictEqual(getLocale(), 'en');
    });

    test('getLocale falls back to documentElement.lang', () => {
        global.window.__locale = null;
        global.document.documentElement.lang = 'ar';
        assert.strictEqual(getLocale(), 'ar');
    });

    test('getDirection returns correct dir and isRtl detects properly', () => {
        global.window.__dir = 'rtl';
        assert.strictEqual(getDirection(), 'rtl');
        assert.strictEqual(isRtl(), true);

        global.window.__dir = 'ltr';
        assert.strictEqual(getDirection(), 'ltr');
        assert.strictEqual(isRtl(), false);
    });

    test('t() translates existing nested keys properly', () => {
        global.window.__translations = {
            login: {
                welcome: 'مرحباً بك',
                greeting: 'أهلاً يا :name',
            },
        };

        assert.strictEqual(t('login.welcome'), 'مرحباً بك');
        assert.strictEqual(t('login.greeting', '', { name: 'محمد' }), 'أهلاً يا محمد');
    });

    test('t() returns fallback when translation key is missing', () => {
        global.window.__translations = {};
        assert.strictEqual(t('common.unknown', 'نص افتراضي'), 'نص افتراضي');
    });

    test('t() safely handles missing window or translations object', () => {
        global.window.__translations = null;
        assert.strictEqual(t('any.key', 'احتياطي'), 'احتياطي');
    });

    test('all Section 1 page controllers explicitly import t from i18n.js', async () => {
        const fs = await import('node:fs');
        const path = await import('node:path');
        const dir = path.resolve('resources/js/mobile/pages');
        const section1Files = [
            'onboardingPage.js',
            'authWelcomePage.js',
            'loginPage.js',
            'registerPage.js',
            'loginOtpPage.js',
            'forgotPasswordPage.js',
            'newPasswordPage.js',
            'completeProfilePage.js',
            'gatewayPage.js',
            'activeDoctorPage.js',
            'scanWorkspaceQrPage.js',
        ];

        for (const file of section1Files) {
            const filePath = path.join(dir, file);
            assert.ok(fs.existsSync(filePath), `File exists: ${file}`);
            const content = fs.readFileSync(filePath, 'utf8');
            const usesT = /\bt\s*\(/.test(content);
            if (usesT) {
                const importsT = /import\s+.*?\bt\b.*?from\s+['"]\.\.\/services\/i18n\.js['"]/.test(content);
                assert.ok(importsT, `${file} must explicitly import { t } from '../services/i18n.js' to prevent ReferenceError in test/worker environments`);
            }
        }
    });

    test('all t() keys used across JS codebase exist in both ar and en dictionaries', async () => {
        const fs = await import('node:fs');
        const path = await import('node:path');
        const { execSync } = await import('node:child_process');

        // 1. Load authoritative dictionaries via PHP
        const arDict = JSON.parse(execSync('php -r "echo json_encode(require \'lang/ar/mobile.php\');"', { encoding: 'utf8' }));
        const enDict = JSON.parse(execSync('php -r "echo json_encode(require \'lang/en/mobile.php\');"', { encoding: 'utf8' }));

        function flatten(obj, prefix = '') {
            let res = {};
            for (const [k, v] of Object.entries(obj)) {
                const key = prefix ? `${prefix}.${k}` : k;
                if (v && typeof v === 'object' && !Array.isArray(v)) {
                    Object.assign(res, flatten(v, key));
                } else {
                    res[key] = v;
                }
            }
            return res;
        }

        const flatAr = flatten(arDict);
        const flatEn = flatten(enDict);

        // 2. Scan all JS files in resources/js/mobile
        function walk(dir) {
            let results = [];
            const list = fs.readdirSync(dir);
            list.forEach(file => {
                file = path.join(dir, file);
                const stat = fs.statSync(file);
                if (stat && stat.isDirectory()) results = results.concat(walk(file));
                else if (file.endsWith('.js')) results.push(file);
            });
            return results;
        }

        const files = walk('resources/js/mobile');
        const regex = /(?<![a-zA-Z0-9_$])t\s*\(\s*(["'])(.*?)\1/g;
        const usedKeys = new Set();

        files.forEach(f => {
            const content = fs.readFileSync(f, 'utf8');
            let match;
            while ((match = regex.exec(content)) !== null) {
                const rawKey = match[2];
                if (!rawKey.startsWith('#') && !rawKey.startsWith('.') && !rawKey.startsWith('[') && !rawKey.startsWith('/') && rawKey.length > 1) {
                    const cleanKey = rawKey.startsWith('mobile.') ? rawKey.slice(7) : rawKey;
                    usedKeys.add(cleanKey);
                }
            }
        });

        assert.ok(usedKeys.size >= 100, `Expected at least 100 translation keys in JS, found ${usedKeys.size}`);

        const missingInAr = [];
        const missingInEn = [];

        for (const key of usedKeys) {
            if (!(key in flatAr)) missingInAr.push(key);
            if (!(key in flatEn)) missingInEn.push(key);
        }

        assert.strictEqual(missingInAr.length, 0, `Missing in lang/ar/mobile.php: ${missingInAr.join(', ')}`);
        assert.strictEqual(missingInEn.length, 0, `Missing in lang/en/mobile.php: ${missingInEn.join(', ')}`);
    });

    test('t() strictly prevents Arabic fallback leakage when locale is English', () => {
        global.window.__locale = 'en';
        global.window.__translations = {
            common: {
                loading: 'Loading...',
            },
        };

        // Existing key in EN returns English translation
        assert.strictEqual(t('common.loading', 'جاري التحميل...'), 'Loading...');

        // Missing key with Arabic fallback must NOT return Arabic text in English mode
        const result = t('missing.key.test', 'نص عربي يجب ألا يظهر أبداً');
        assert.strictEqual(/[\u0600-\u06FF]/.test(result), false, 'Must not return Arabic characters when locale is en');
        assert.strictEqual(result, 'missing.key.test', 'Returns key identifier instead of leaked Arabic text');

        // Neutral or English fallback is permitted
        assert.strictEqual(t('another.missing.key', 'Neutral English Fallback'), 'Neutral English Fallback');
    });

    test('t() seamlessly resolves keys with or without mobile. prefix', () => {
        global.window.__locale = 'ar';
        global.window.__translations = {
            scan_qr: {
                camera_starting: 'جاري تشغيل الكاميرا...',
            },
        };

        // Both conventions resolve to the same value
        assert.strictEqual(t('scan_qr.camera_starting'), 'جاري تشغيل الكاميرا...');
        assert.strictEqual(t('mobile.scan_qr.camera_starting'), 'جاري تشغيل الكاميرا...');
    });

    test('placeholder harmonization replaces both :clinic and :name and prevents literal :clinic', () => {
        global.window.__locale = 'en';
        global.window.__translations = {
            scan_qr: {
                clinic_recognized_toast: 'Clinic recognized: :clinic',
                join_success: 'Successfully joined :clinic 🏥',
            },
        };

        // When passing { clinic: 'Dental Center' }
        const r1 = t('scan_qr.clinic_recognized_toast', 'Fallback :clinic', { clinic: 'Dental Center' });
        assert.strictEqual(r1, 'Clinic recognized: Dental Center');
        assert.ok(!r1.includes(':clinic'), 'Must not contain literal :clinic');

        // When caller passes legacy { name: 'Dental Center' }
        const r2 = t('scan_qr.clinic_recognized_toast', 'Fallback :clinic', { name: 'Dental Center' });
        assert.strictEqual(r2, 'Clinic recognized: Dental Center');
        assert.ok(!r2.includes(':clinic'), 'Must not contain literal :clinic');

        // When testing join_success with { name }
        const r3 = t('scan_qr.join_success', 'Joined :clinic', { name: 'Health Hub' });
        assert.strictEqual(r3, 'Successfully joined Health Hub 🏥');
        assert.ok(!r3.includes(':clinic'), 'Must not contain literal :clinic');
    });

    test('toastManager escapeHtml escapes malicious tags and prevents XSS payload execution', async () => {
        const { escapeHtml, showToast } = await import('../../resources/js/mobile/services/toastManager.js');

        // 1. Unit test escapeHtml
        const malicious = '<script>alert("xss")</script><img src=x onerror="steal()">';
        const escaped = escapeHtml(malicious);
        assert.ok(!escaped.includes('<script>'), 'Must escape <');
        assert.ok(!escaped.includes('</script>'), 'Must escape >');
        assert.ok(escaped.includes('&lt;script&gt;'), 'Must replace with &lt;');
        assert.ok(escaped.includes('&lt;img'), 'Must replace <img with &lt;img');

        // 2. DOM test: ensure title and message are set via textContent, not executed innerHTML
        const container = {
            children: [],
            appendChild(child) { this.children.push(child); },
            firstElementChild: { remove() {} },
        };
        global.document = {
            getElementById: (id) => (id === 'toast-container' ? container : null),
            querySelector: () => container,
            createElement: (tag) => {
                const el = {
                    tagName: tag.toUpperCase(),
                    className: '',
                    innerHTML: '',
                    textContent: '',
                    children: [],
                    classList: {
                        add() {},
                        remove() {},
                    },
                    querySelector(sel) {
                        if (sel === '.toast-title') {
                            if (!this._title) this._title = { textContent: '' };
                            return this._title;
                        }
                        if (sel === '.toast-message') {
                            if (!this._msg) this._msg = { textContent: '' };
                            return this._msg;
                        }
                        return null;
                    },
                    addEventListener() {},
                };
                return el;
            },
            documentElement: { lang: 'en', dir: 'ltr' },
        };
        global.requestAnimationFrame = (cb) => cb();

        const xssPayload = '<img src=x onerror=window.__pwned=true>';
        showToast({
            title: xssPayload,
            message: '<script>window.__executed=true</script>',
            type: 'error',
        });

        assert.strictEqual(container.children.length, 1, 'Toast was created in container');
        const toastEl = container.children[0];
        const titleNode = toastEl.querySelector('.toast-title');
        const msgNode = toastEl.querySelector('.toast-message');

        assert.strictEqual(titleNode.textContent, xssPayload, 'Title is plain textContent');
        assert.strictEqual(msgNode.textContent, '<script>window.__executed=true</script>', 'Message is plain textContent');
        assert.ok(!toastEl.innerHTML.includes('<img src=x'), 'innerHTML template must NOT contain injected tag');
    });

    test('apiService request uses dynamic Accept-Language header matching current locale', async () => {
        const { getLocale } = await import('../../resources/js/mobile/services/i18n.js');
        const { default: api } = await import('../../resources/js/mobile/services/apiService.js');

        let capturedHeaders = null;
        global.fetch = async (url, options) => {
            capturedHeaders = options.headers;
            return {
                ok: true,
                status: 200,
                json: async () => ({ success: true }),
            };
        };

        // Case A: English locale
        global.window.__locale = 'en';
        await api.get('/v1/test-endpoint');
        assert.strictEqual(capturedHeaders['Accept-Language'], 'en', 'Header Accept-Language must be en');

        // Case B: Arabic locale
        global.window.__locale = 'ar';
        await api.get('/v1/test-endpoint');
        assert.strictEqual(capturedHeaders['Accept-Language'], 'ar', 'Header Accept-Language must be ar');
    });

    test('apiService localizes 400/401/403/404/422/429 status codes with zero Arabic in English', async () => {
        const { default: api } = await import('../../resources/js/mobile/services/apiService.js');
        const { execSync } = await import('node:child_process');

        // Load authoritative English translations
        const enDict = JSON.parse(execSync('php -r "echo json_encode(require \'lang/en/mobile.php\');"', { encoding: 'utf8' }));
        global.window.__locale = 'en';
        global.window.__translations = enDict;

        const testStatuses = [400, 401, 403, 404, 422, 429, 500];

        for (const status of testStatuses) {
            global.fetch = async () => ({
                ok: false,
                status,
                json: async () => ({}),
            });

            try {
                await api.get('/v1/status-test');
                assert.fail(`Expected error for status ${status}`);
            } catch (err) {
                assert.strictEqual(err.status, status);
                assert.ok(err.message && err.message.length > 0, `Error message exists for ${status}`);
                assert.ok(!/[\u0600-\u06FF]/.test(err.message), `Error message for status ${status} must not contain leaked Arabic in EN mode: "${err.message}"`);
            }
        }
    });

    test('static audit: Section 1 page controllers have zero unlocalized Arabic strings in UI code', async () => {
        const fs = await import('node:fs');
        const path = await import('node:path');
        const dir = path.resolve('resources/js/mobile/pages');
        const section1Files = [
            'onboardingPage.js',
            'authWelcomePage.js',
            'loginPage.js',
            'registerPage.js',
            'loginOtpPage.js',
            'forgotPasswordPage.js',
            'newPasswordPage.js',
            'completeProfilePage.js',
            'gatewayPage.js',
            'activeDoctorPage.js',
            'scanWorkspaceQrPage.js',
        ];

        const violations = [];

        for (const file of section1Files) {
            const content = fs.readFileSync(path.join(dir, file), 'utf8');
            const lines = content.split('\n');

            lines.forEach((line, idx) => {
                const uncommented = line.replace(/\/\/.*$/, '').replace(/\/\*.*?\*\//g, '');
                if (/[\u0600-\u06FF]/.test(uncommented)) {
                    // Allowed: t(...) calls, form value matches (dataset check, checkbox value check), locale ternary delimiter
                    const isTCall = /\bt\s*\(/.test(uncommented);
                    const isAllowedValueCheck = uncommented.includes("val === 'لا أعلم'")
                        || uncommented.includes("cb.value.includes('لا أعاني')")
                        || uncommented.includes("currentLocale === 'en' ? ', ' : '، '")
                        || uncommented.includes("getLocale() === 'en' ? ', ' : '، '");

                    if (!isTCall && !isAllowedValueCheck) {
                        violations.push(`${file}:${idx + 1}: ${uncommented.trim()}`);
                    }
                }
            });
        }

        assert.strictEqual(violations.length, 0, `Found unlocalized Arabic in Section 1 controllers:\n${violations.join('\n')}`);
    });
});

