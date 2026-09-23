const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/home/mosaber/.local/bin/google-chrome',
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1440, height: 960 });

    await page.goto('http://127.0.0.1:8000/mobile/profile/diet-instructions', { waitUntil: 'networkidle' });
    await page.waitForTimeout(1000);

    const phone = await page.$('#phone-simulator-shell');

    // Scroll to middle
    await page.evaluate(() => {
        const sc = document.querySelector('#phone-simulator-shell .overflow-y-auto');
        if (sc) sc.scrollTop = 480;
    });
    await page.waitForTimeout(500);
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/diet_scroll_mid.png' });
    }

    // Scroll to bottom
    await page.evaluate(() => {
        const sc = document.querySelector('#phone-simulator-shell .overflow-y-auto');
        if (sc) sc.scrollTop = sc.scrollHeight;
    });
    await page.waitForTimeout(500);
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/diet_scroll_bottom.png' });
    }

    await browser.close();
    console.log('Scroll screenshots saved!');
})();
