const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ 
        headless: true,
        executablePath: '/home/mosaber/.cache/ms-playwright/chromium-1234/chrome-linux64/chrome',
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    page.on('console', msg => console.log('BROWSER LOG:', msg.text()));
    page.on('pageerror', err => console.log('BROWSER ERROR:', err.message));

    await page.setViewportSize({ width: 520, height: 980 });
    const encodedId = encodeURIComponent('0-interactiveapp-📱-التطبيق-التفاعلي-الشامل--live-mobile-app');
    await page.goto(`http://localhost:6006/iframe.html?id=${encodedId}&viewMode=story`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(600);

    console.log('Testing click on link [href="/book-appointment"]...');
    const result = await page.evaluate(() => {
        const link = document.querySelector('a[href="/book-appointment"]');
        if (!link) return { found: false };
        console.log('Found link:', link.outerHTML.slice(0, 100));
        link.click();
        return {
            found: true,
            bodyText: document.body.innerText.slice(0, 300)
        };
    });
    console.log('Result:', result);
    await page.waitForTimeout(500);
    const textAfter = await page.textContent('body');
    console.log('Text after 500ms:', textAfter.slice(0, 300));
    await browser.close();
})();
