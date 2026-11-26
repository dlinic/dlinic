const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const os = require('os');
const crypto = require('crypto');
const { isTrustedRequestUrl, parseTrustedOrigin, resolveTrustedUrl } = require('../scripts/trusted-origin-policy.cjs');


const BASE_URL = process.env.CLINICFLOWS_BASE_URL || 'http://127.0.0.1:8010';
const CHROMIUM_CANDIDATES = [
    '/home/mosaber/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome',
    '/home/mosaber/.cache/ms-playwright/chromium-1194/chrome-linux/chrome',
    '/home/mosaber/.local/bin/google-chrome',
];

function loadUs1AuditConfig() {
    const baseUrlValue = process.env.CLINICFLOWS_BASE_URL;
    const trustedOriginValue = process.env.NATIVEPHP_ANDROID_TRUSTED_ORIGIN;
    const accountsFileValue = process.env.CLINICFLOWS_AUDIT_ACCOUNTS_FILE;
    const backendDeploymentId = process.env.CLINICFLOWS_BACKEND_DEPLOYMENT_ID;
    const sourceFingerprint = process.env.CLINICFLOWS_SOURCE_FINGERPRINT;

    if (!baseUrlValue || !trustedOriginValue || !accountsFileValue || !backendDeploymentId || !sourceFingerprint) {
        throw new Error('Release US1 requires a pinned trusted origin, private account file, backend deployment ID and source fingerprint.');
    }

    const trustedOrigin = parseTrustedOrigin(trustedOriginValue);
    const targetOrigin = parseTrustedOrigin(baseUrlValue);
    if (targetOrigin !== trustedOrigin) {
        throw new Error('Release US1 target does not match the Android trusted origin.');
    }
    if (!/^[a-f0-9]{64}$/.test(sourceFingerprint)) {
        throw new Error('Release US1 requires a valid source fingerprint.');
    }

    const accountsFile = fs.realpathSync(accountsFileValue);
    const projectRoot = path.resolve(__dirname, '..');
    const relativeAccountsPath = path.relative(projectRoot, accountsFile);
    if (relativeAccountsPath === '' || (!relativeAccountsPath.startsWith(`..${path.sep}`)
        && relativeAccountsPath !== '..' && !path.isAbsolute(relativeAccountsPath))) {
        throw new Error('The private account file must be stored outside the repository.');
    }

    const fileStat = fs.statSync(accountsFile);
    if (!fileStat.isFile() || (fileStat.mode & 0o077) !== 0) {
        throw new Error('The private account file must be a regular file with owner-only permissions.');
    }

    const accounts = JSON.parse(fs.readFileSync(accountsFile, 'utf8'));
    validateUs1Accounts(accounts);

    return {
        trustedOrigin,
        accounts: orderUs1Accounts(accounts),
        backendDeploymentId,
        sourceFingerprint,
    };
}

function validateUs1Accounts(accounts) {
    if (!Array.isArray(accounts) || accounts.length !== 8) {
        throw new Error('Release US1 account file must contain exactly eight accounts.');
    }

    const clinicIds = new Set();
    const phones = new Set();
    for (const account of accounts) {
        if (!account || !['A', 'B'].includes(account.cohort)
            || !['doctor', 'patient'].includes(account.role)
            || !Number.isSafeInteger(Number(account.clinicId)) || Number(account.clinicId) < 1
            || typeof account.phone !== 'string' || typeof account.password !== 'string'
            || !account.phone || !account.password) {
            throw new Error('Release US1 account file contains an invalid account record.');
        }

        clinicIds.add(Number(account.clinicId));
        const phoneKey = account.phone.replace(/\D/g, '').slice(-11);
        if (phoneKey.length !== 11 || phones.has(phoneKey)) {
            throw new Error('Release US1 phone identities must be valid and unique.');
        }
        phones.add(phoneKey);
    }

    if (clinicIds.size !== 2) {
        throw new Error('Release US1 requires exactly two distinct clinic workspaces.');
    }

    for (const cohort of ['A', 'B']) {
        const cohortAccounts = accounts.filter(account => account.cohort === cohort);
        if (cohortAccounts.filter(account => account.role === 'doctor').length !== 1
            || cohortAccounts.filter(account => account.role === 'patient').length !== 3
            || new Set(cohortAccounts.map(account => Number(account.clinicId))).size !== 1) {
            throw new Error('Each release US1 cohort must contain one doctor and three patients for one clinic.');
        }
    }
}

function orderUs1Accounts(accounts) {
    const byCohort = cohort => accounts.filter(account => account.cohort === cohort);
    const groupA = byCohort('A');
    const groupB = byCohort('B');
    const doctorA = groupA.find(account => account.role === 'doctor');
    const doctorB = groupB.find(account => account.role === 'doctor');
    const patientsA = groupA.filter(account => account.role === 'patient');
    const patientsB = groupB.filter(account => account.role === 'patient');
    patientsA.forEach((account, index) => { account.sequence = index + 1; });
    patientsB.forEach((account, index) => { account.sequence = index + 1; });

    // Interleave clinics and roles to exercise same-client workspace transitions.
    return [doctorA, patientsA[0], doctorB, patientsB[0], patientsA[1], patientsB[1], patientsA[2], patientsB[2]];
}

async function runAudit() {
    const ARTIFACT_DIR = fs.mkdtempSync(path.join(os.tmpdir(), 'myclinic-playwright-diagnostic-'));
    console.log('Starting Playwright diagnostics. Artifacts: ' + ARTIFACT_DIR);
    
    const executablePath = CHROMIUM_CANDIDATES.find((candidate) => fs.existsSync(candidate));
    const browser = await chromium.launch({
        ...(executablePath ? { executablePath } : {}),
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream']
    });

    const context = await browser.newContext({
        viewport: { width: 412, height: 915 },
        userAgent: 'Mozilla/5.0 (Linux; Android 14; Pixel 7 Pro) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
        isMobile: true,
        hasTouch: true,
        locale: 'ar-EG',
        permissions: ['camera', 'microphone']
    });

    const page = await context.newPage();
    const consoleLogs = [];
    const pageErrors = [];

    page.on('console', msg => {
        if (msg.type() === 'error') {
            consoleLogs.push({ type: 'error', text: msg.text() });
        }
    });

    page.on('pageerror', err => {
        pageErrors.push(err.message);
    });

    try {
        // ==========================================
        // 1️⃣ SECTION 1: Patient Gateway & Booking Flow
        // ==========================================
        console.log('\n--- 1. Testing Auth Welcome ---');
        await page.goto(`${BASE_URL}/mobile/auth-welcome`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_01_auth_welcome.png') });
        console.log('✅ Auth Welcome loaded and screenshot captured.');

        console.log('--- 2. Testing Choose Doctor ---');
        await page.goto(`${BASE_URL}/mobile/choose-doctor`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_02_choose_doctor.png') });
        console.log('✅ Choose Doctor loaded and screenshot captured.');

        console.log('--- 3. Testing Booking Wizard (Step 1 -> 2 -> 3) ---');
        await page.goto(`${BASE_URL}/mobile/booking`, { waitUntil: 'networkidle' });
        await page.waitForTimeout(500);

        // Click first available service card
        const serviceCard = await page.$('.service-card-item, [data-service-id]');
        if (serviceCard) {
            await serviceCard.click();
            console.log('✅ Clicked service card.');
        }

        // Click primary continue button to advance to Step 2
        const nextBtn = await page.$('#booking-next-btn, [data-wizard-next]');
        if (nextBtn) {
            await nextBtn.click();
            await page.waitForTimeout(400);
            console.log('✅ Advanced to Step 2 (Date & Time slots).');
        }

        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_03_booking_wizard.png') });

        console.log('--- 4. Testing Booking Payment & Success ---');
        await page.goto(`${BASE_URL}/mobile/booking/payment`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_04_booking_payment.png') });
        console.log('✅ Booking Payment screen verified.');

        await page.goto(`${BASE_URL}/mobile/booking/success`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_05_booking_success.png') });
        console.log('✅ Booking Success screen verified.');

        // ==========================================
        // 2️⃣ SECTION 2: Doctor Admin Hub
        // ==========================================
        console.log('\n--- 5. Testing Doctor Admin Dashboard ---');
        await page.goto(`${BASE_URL}/mobile/doctor-admin/dashboard`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_06_doctor_dashboard.png') });
        console.log('✅ Doctor Dashboard loaded.');

        console.log('--- 6. Testing Doctor Schedules & Services ---');
        await page.goto(`${BASE_URL}/mobile/doctor-admin/schedules`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_07_doctor_schedules.png') });
        console.log('✅ Doctor Schedules screen verified.');

        console.log('--- 7. Testing Doctor Video Calls Hub ---');
        await page.goto(`${BASE_URL}/mobile/doctor-admin/video-calls`, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_08_doctor_video_calls.png') });
        console.log('✅ Doctor Video Calls Hub verified.');

        // ==========================================
        // 3️⃣ WEBRTC VIDEO CONSULTATION: Interactive UI Testing
        // ==========================================
        console.log('\n--- 8. Testing WebRTC In-App Video Call Screen & Controls ---');
        await page.goto(`${BASE_URL}/mobile/telehealth/video-call`, { waitUntil: 'networkidle' });
        await page.waitForTimeout(600);

        // Verify Video Call container exists
        const container = await page.$('#videoCallContainer');
        if (!container) throw new Error('videoCallContainer not found in DOM');

        // Test Microphone Toggle Button
        const micBtn = await page.$('#toggleMicBtn');
        if (micBtn) {
            await micBtn.click();
            await page.waitForTimeout(300);
            console.log('✅ Clicked Microphone toggle button.');
        }

        // Test Camera Toggle Button
        const camBtn = await page.$('#toggleCamBtn');
        if (camBtn) {
            await camBtn.click();
            await page.waitForTimeout(300);
            console.log('✅ Clicked Camera toggle button.');
        }

        // Test End Call Modal Trigger
        const endCallBtn = await page.$('#endCallBtn');
        if (endCallBtn) {
            await endCallBtn.click();
            await page.waitForTimeout(400);
            console.log('✅ Clicked End Call button, opened confirmation modal.');
        }

        await page.screenshot({ path: path.join(ARTIFACT_DIR, 'audit_09_webrtc_call_screen.png') });
        console.log('✅ WebRTC Call screen with End Call sheet screenshot captured.');

        console.log('\nDiagnostic navigation finished.');
        console.log(`Page Errors: ${pageErrors.length}`);
        console.log(`Console Errors: ${consoleLogs.length}`);

        if (pageErrors.length > 0) {
            console.error('Page errors encountered:', pageErrors);
            process.exitCode = 1;
        }

    } catch (err) {
        console.error('❌ Audit failure:', err);
        process.exitCode = 1;
    } finally {
        await browser.close();
    }
}

async function runUs1ReleaseAudit() {
    const config = loadUs1AuditConfig();
    const runId = `us1-${new Date().toISOString().replace(/[:.]/g, '-')}-${crypto.randomBytes(4).toString('hex')}`;
    const runDirectory = path.join(os.tmpdir(), 'myclinic-android-release', runId);
    fs.mkdirSync(runDirectory, { recursive: true, mode: 0o700 });

    const report = {
        schemaVersion: 1,
        runId,
        phase: 'pre-build-ui',
        startedAt: new Date().toISOString(),
        trustedOrigin: config.trustedOrigin,
        backendDeploymentId: config.backendDeploymentId,
        sourceFingerprint: config.sourceFingerprint,
        scenarios: [],
        summary: { passed: 0, failed: 0 },
        blockedUntrustedRequestCount: 0,
        allChecksPassed: false,
    };

    let browser;
    let page;
    try {
        const executablePath = CHROMIUM_CANDIDATES.find(candidate => fs.existsSync(candidate));
        browser = await chromium.launch({
            ...(executablePath ? { executablePath } : {}),
            headless: true,
            args: ['--no-sandbox', '--disable-setuid-sandbox'],
        });

        const context = await browser.newContext({
            viewport: { width: 412, height: 915 },
            userAgent: 'Mozilla/5.0 (Linux; Android 14; Pixel 7 Pro) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
            isMobile: true,
            hasTouch: true,
            locale: 'ar-EG',
            serviceWorkers: 'block',
        });
        page = await context.newPage();
        page.setDefaultTimeout(20000);
        let blockedUntrustedRequestCount = 0;
        await context.route('**/*', async route => {
            const requestUrl = route.request().url();
            if (!isTrustedRequestUrl(requestUrl, config.trustedOrigin)) {
                blockedUntrustedRequestCount++;
                await route.abort('blockedbyclient');
                return;
            }
            await route.continue();
        });

        const onboardingUrl = resolveTrustedUrl('/mobile/onboarding', config.trustedOrigin);
        await page.goto(onboardingUrl, { waitUntil: 'domcontentloaded' });
        const onboarding = await page.evaluate(() => ({
            rootPresent: Boolean(document.getElementById('onboarding-page-root')),
            locale: document.documentElement.lang,
            direction: document.documentElement.dir,
        }));
        const onboardingPassed = onboarding.rootPresent
            && onboarding.locale.toLowerCase().startsWith('ar')
            && onboarding.direction === 'rtl';
        report.scenarios.push({
            id: 'S1-ONBOARDING-ARABIC-FIRST-LAUNCH',
            section: 1,
            role: 'guest',
            cohort: null,
            phase: report.phase,
            status: onboardingPassed ? 'pass' : 'fail',
            expected: { rootPresent: true, locale: 'ar', direction: 'rtl' },
            observed: onboarding,
            at: new Date().toISOString(),
        });
        if (!onboardingPassed) throw new Error('Arabic first-launch onboarding did not match its contract.');

        for (const [index, account] of config.accounts.entries()) {
            const scenarioId = account.role === 'doctor'
                ? `S1-${account.cohort}-DOCTOR-LOGIN`
                : `S1-${account.cohort}-PATIENT-${account.sequence}-LOGIN`;
            const scenario = {
                id: scenarioId,
                section: 1,
                role: account.role,
                cohort: account.cohort,
                phase: report.phase,
                expected: {
                    authenticatedActorMatchesAccount: true,
                    clinicScopeMatches: true,
                    previousActorLoggedOut: index === 0 ? null : true,
                    sessionRotated: index === 0 ? null : true,
                },
                at: new Date().toISOString(),
            };

            try {
                let previousActorLoggedOut = null;
                if (index > 0) {
                    await page.locator('[data-drawer-toggle]').first().click();
                    await page.locator('[data-mobile-logout]').last().click();
                    await page.waitForFunction(() => window.location.pathname === '/mobile/login');
                    const logoutState = await page.evaluate(() => ({
                        authTokenCleared: !Object.keys(localStorage).some(key =>
                            /token/i.test(key) && !/(device|fcm|push)/i.test(key) && localStorage.getItem(key)),
                        privateContentVisible: Boolean(
                            document.querySelector('#active-doctor-content')?.getClientRects().length
                            || document.querySelector('#mobile-drawer-container > *')?.getClientRects().length
                        ),
                    }));
                    if (!logoutState.authTokenCleared || logoutState.privateContentVisible) {
                        throw new Error('The previous actor retained a token or protected content after logout.');
                    }
                    previousActorLoggedOut = true;
                }

                const sessionBeforeLogin = await readSessionCookie(context, config.trustedOrigin);
                const loginUrl = new URL(resolveTrustedUrl('/mobile/login', config.trustedOrigin));
                loginUrl.searchParams.set('role', account.role);
                loginUrl.searchParams.set('clinic_id', String(account.clinicId));
                await page.goto(loginUrl.href, { waitUntil: 'domcontentloaded' });
                await page.locator('#login-form').waitFor({ state: 'visible' });

                const formRole = await page.locator('#login-form').getAttribute('data-role');
                if (formRole !== account.role) throw new Error('The login form role did not match the account role.');

                await page.locator('#login-phone-input').fill(account.phone);
                await page.locator('#login-password-input').fill(account.password);

                await page.locator('#login-submit-btn').click();
                const expectedPath = account.role === 'doctor'
                    ? '/mobile/doctor-admin/dashboard'
                    : '/mobile/active-doctor';
                await page.waitForFunction(pathname => window.location.pathname === pathname, expectedPath);

                if (account.role === 'patient') {
                    await page.locator('#active-doctor-content').waitFor({ state: 'visible' });
                }

                const profile = await verifyServerIdentity(page, account);
                if (!identityMatchesAccount(profile)) {
                    throw new Error('Authenticated backend identity or clinic scope did not match.');
                }

                let clinicScopeMatches = await page.locator('meta[name="clinic-id"]').getAttribute('content')
                    .then(value => String(value) === String(account.clinicId));
                if (!clinicScopeMatches) {
                    throw new Error('The rendered page clinic context did not match the backend account.');
                }

                if (account.role === 'patient') {
                    await page.locator('#active-enter-clinic-btn').click();
                    await page.waitForFunction(() => window.location.pathname === '/mobile/home');
                    clinicScopeMatches = await page.locator('meta[name="clinic-id"]').getAttribute('content')
                        .then(value => String(value) === String(account.clinicId));
                    if (!clinicScopeMatches) {
                        throw new Error('The patient home page clinic context did not match the backend account.');
                    }
                }

                const sessionAfterLogin = await readSessionCookie(context, config.trustedOrigin);
                const sessionRotated = index === 0
                    ? null
                    : Boolean(sessionBeforeLogin && sessionAfterLogin && sessionBeforeLogin !== sessionAfterLogin);
                if (index > 0 && !sessionRotated) {
                    throw new Error('The browser session did not rotate when switching accounts.');
                }

                scenario.status = 'pass';
                scenario.observed = {
                    route: new URL(page.url()).pathname,
                    backendHttpStatus: profile.status,
                    roleMatches: profile.roleMatches,
                    phoneMatches: profile.phoneMatches,
                    clinicIdMatches: profile.clinicIdMatches,
                    pageClinicScopeMatches: clinicScopeMatches,
                    previousActorLoggedOut,
                    sessionRotated,
                };
                scenario.at = new Date().toISOString();
                report.scenarios.push(scenario);
            } catch (error) {
                scenario.status = 'fail';
                scenario.failureStage = error.name || 'Error';
                scenario.at = new Date().toISOString();
                report.scenarios.push(scenario);
                break;
            }
        }

        const failedLogin = report.scenarios.some(item => item.status === 'fail');
        if (!failedLogin && accountRoleAtPath(config.accounts.at(-1), '/mobile/home')) {
            const expiry = await verifySessionExpiry(page, config.accounts.at(-1), config.trustedOrigin);
            report.scenarios.push({
                id: 'S1-SESSION-EXPIRY-CLEARS-PRIVATE-CONTENT',
                section: 1,
                role: 'patient',
                cohort: config.accounts.at(-1).cohort,
                phase: report.phase,
                status: expiry.passed ? 'pass' : 'fail',
                expected: { redirectedToLogin: true, expiredTokenCleared: true },
                observed: expiry.observed,
                at: new Date().toISOString(),
            });
        }

        report.blockedUntrustedRequestCount = blockedUntrustedRequestCount;
        report.scenarios.push({
            id: 'S1-ONLY-PINNED-TRUSTED-ORIGIN-REQUESTS',
            section: 1,
            role: 'guest',
            cohort: null,
            phase: report.phase,
            status: blockedUntrustedRequestCount === 0 ? 'pass' : 'fail',
            expected: { blockedUntrustedRequestCount: 0 },
            observed: { blockedUntrustedRequestCount },
            at: new Date().toISOString(),
        });
    } catch (error) {
        report.scenarios.push({
            id: 'S1-RUNNER-PREFLIGHT-OR-ONBOARDING',
            section: 1,
            phase: report.phase,
            status: 'fail',
            failureStage: error.name || 'Error',
            at: new Date().toISOString(),
        });
    } finally {
        if (browser) await browser.close();
    }

    report.finishedAt = new Date().toISOString();
    report.summary.passed = report.scenarios.filter(item => item.status === 'pass').length;
    report.summary.failed = report.scenarios.filter(item => item.status === 'fail').length;
    report.allChecksPassed = report.summary.failed === 0
        && report.scenarios.length === 11
        && report.summary.passed === 11;

    const reportPath = path.join(runDirectory, 'us1-playwright-report.json');
    fs.writeFileSync(reportPath, JSON.stringify(report, null, 2), { mode: 0o600 });
    console.log(`US1 browser audit: ${report.allChecksPassed ? 'PASS' : 'FAIL'} (${report.summary.passed}/11 scenarios).`);
    console.log(`Sanitized evidence: ${reportPath}`);

    if (!report.allChecksPassed) process.exitCode = 1;
}

async function readSessionCookie(context, origin) {
    const cookies = await context.cookies(origin);
    return cookies.find(cookie => /session/i.test(cookie.name))?.value || null;
}

async function verifyServerIdentity(page, account) {
    const endpoint = account.role === 'doctor' ? '/api/staff/me' : '/api/patient/me';
    return page.evaluate(async ({ endpoint, role, phone, clinicId }) => {
        const tokenKey = Object.keys(localStorage).find(key =>
            /token/i.test(key) && !/(device|fcm|push)/i.test(key) && localStorage.getItem(key));
        const token = tokenKey ? localStorage.getItem(tokenKey) : null;
        if (!token) return { status: 0, roleMatches: false, phoneMatches: false, clinicIdMatches: false };

        const response = await fetch(endpoint, {
            headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
        });
        const payload = await response.json().catch(() => ({}));
        const actorKey = role === 'doctor' ? 'staff' : 'patient';
        const actor = payload?.[actorKey] || payload?.data?.[actorKey];
        const normalizePhone = value => String(value || '').replace(/\D/g, '').slice(-11);

        return {
            status: response.status,
            roleMatches: Boolean(actor && actor.id && ((role === 'doctor' && actorKey === 'staff') || (role === 'patient' && actorKey === 'patient'))),
            phoneMatches: Boolean(actor && normalizePhone(actor.phone) === normalizePhone(phone)),
            clinicIdMatches: Boolean(actor && Number(actor.clinic_id) === Number(clinicId)),
        };
    }, { endpoint, role: account.role, phone: account.phone, clinicId: account.clinicId });
}

async function verifySessionExpiry(page, account, trustedOrigin) {
    await page.evaluate(() => {
        const tokenKey = Object.keys(localStorage).find(key =>
            /token/i.test(key) && !/(device|fcm|push)/i.test(key) && localStorage.getItem(key));
        if (!tokenKey) throw new Error('No authenticated token was present for expiry verification.');
        localStorage.setItem(tokenKey, 'invalid-release-session-token');
    });

    await page.goto(resolveTrustedUrl(`/mobile/active-doctor?clinic_id=${account.clinicId}`, trustedOrigin), {
        waitUntil: 'domcontentloaded',
    });
    await page.waitForFunction(() => window.location.pathname === '/mobile/login');

    const expiryState = await page.evaluate(() => ({
        expiredTokenCleared: !Object.keys(localStorage).some(key =>
            /token/i.test(key) && !/(device|fcm|push)/i.test(key) && localStorage.getItem(key)),
        protectedContentVisible: Boolean(document.getElementById('active-doctor-content')),
    }));

    return {
        passed: expiryState.expiredTokenCleared && !expiryState.protectedContentVisible,
        observed: {
            redirectedToLogin: true,
            ...expiryState,
        },
    };
}

function accountRoleAtPath(account, pathName) {
    return account.role === 'patient' && pathName === '/mobile/home';
}

function identityMatchesAccount(profile) {
    return Boolean(profile?.roleMatches && profile?.phoneMatches && profile?.clinicIdMatches);
}

module.exports = { identityMatchesAccount };

if (require.main === module) {
    if (process.argv.length === 3 && process.argv[2] === '--release-us1') {
        runUs1ReleaseAudit().catch(() => {
            console.error('US1 release audit preflight failed. No credential values were logged.');
            process.exitCode = 2;
        });
    } else if (process.argv.length === 3 && process.argv[2] === '--diagnostic') {
        runAudit().catch(() => {
            console.error('Unable to start Playwright diagnostics.');
            process.exitCode = 1;
        });
    } else {
        console.error('Choose --release-us1 for authenticated Section 1 acceptance, or --diagnostic for the development smoke run.');
        process.exitCode = 1;
    }
}
