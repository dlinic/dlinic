const { chromium } = require('playwright');
const path = require('path');

const outDir = path.resolve(__dirname, '../storage/screenshots/i18n_review');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
    });

    const page = await context.newPage();

    // 1. Arabic Login Screen
    await page.goto('http://127.0.0.1:8000/mobile/login?locale=ar', { waitUntil: 'networkidle' });
    await page.waitForTimeout(300);
    await page.screenshot({ path: path.join(outDir, '03_login_ar_fixed.png') });
    console.log('[SAVED] 03_login_ar_fixed.png');

    // 2. Open Modal in Arabic
    const langBtnAr = await page.$('#language-switcher-btn, [data-open-language-modal]');
    if (langBtnAr) {
        await langBtnAr.click();
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(outDir, 'modal_ar_fixed.png') });
        console.log('[SAVED] modal_ar_fixed.png');
    }

    // 3. English Login Screen
    await page.goto('http://127.0.0.1:8000/mobile/login?locale=en', { waitUntil: 'networkidle' });
    await page.waitForTimeout(300);
    await page.screenshot({ path: path.join(outDir, '03_login_en_fixed.png') });
    console.log('[SAVED] 03_login_en_fixed.png');

    // 4. Open Modal in English
    const langBtnEn = await page.$('#language-switcher-btn, [data-open-language-modal]');
    if (langBtnEn) {
        await langBtnEn.click();
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(outDir, 'modal_en_fixed.png') });
        console.log('[SAVED] modal_en_fixed.png');
    }

    await browser.close();
    console.log('Verification screenshots captured successfully!');
})();
