const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const screens = [
    { name: '01_onboarding', path: '/mobile/onboarding' },
    { name: '02_auth_welcome', path: '/mobile/auth-welcome' },
    { name: '03_login', path: '/mobile/login' },
    { name: '04_register', path: '/mobile/register' },
    { name: '05_login_otp', path: '/mobile/login-otp' },
    { name: '06_forgot_password', path: '/mobile/forgot-password' },
    { name: '07_new_password', path: '/mobile/new-password' },
    { name: '08_complete_profile', path: '/mobile/complete-profile' },
    { name: '09_workspaces', path: '/mobile/workspaces' },
    { name: '10_choose_doctor', path: '/mobile/choose-doctor' },
    { name: '11_active_doctor', path: '/mobile/active-doctor' },
    { name: '12_scan_qr', path: '/mobile/scan-qr' },
];

const locales = ['ar', 'en'];
const outDir = path.resolve(__dirname, '../storage/screenshots/i18n_review');
if (!fs.existsSync(outDir)) {
    fs.mkdirSync(outDir, { recursive: true });
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 }, // iPhone 14 / standard mobile viewport
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
    });

    const page = await context.newPage();
    let totalCaptured = 0;

    for (const locale of locales) {
        for (const screen of screens) {
            const url = `http://127.0.0.1:8000${screen.path}?locale=${locale}`;
            try {
                await page.goto(url, { waitUntil: 'networkidle', timeout: 15000 });
                // Short settle time for animations
                await page.waitForTimeout(300);

                const fileName = `${screen.name}_${locale}.png`;
                const filePath = path.join(outDir, fileName);
                await page.screenshot({ path: filePath, fullPage: false });
                console.log(`[SAVED] ${fileName}`);
                totalCaptured++;
            } catch (err) {
                console.error(`[ERROR] Failed ${screen.name} (${locale}):`, err.message);
            }
        }
    }

    await browser.close();
    console.log(`\nAll visual captures finished! Total: ${totalCaptured}/24 screenshots.`);
})();
