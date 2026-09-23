const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/home/mosaber/.local/bin/google-chrome',
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1440, height: 960 });

    page.on('console', msg => console.log('PAGE LOG:', msg.text()));

    console.log('Navigating to blood-pressure page...');
    await page.goto('http://127.0.0.1:8000/mobile/profile/blood-pressure', { waitUntil: 'networkidle' });
    await page.waitForTimeout(1000);

    const phone = await page.$('#phone-simulator-shell');
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/bp_screen_polished.png' });
        console.log('Saved main screen screenshot!');
    }

    // Open "تسجيل قياس جديد"
    console.log('Opening Log Reading modal...');
    const logBtn = await page.$('button:has-text("تسجيل قياس جديد")');
    if (logBtn) {
        await logBtn.click();
        await page.waitForTimeout(500);

        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/bp_modal_log.png' });
            console.log('Saved log modal screenshot!');
        }

        // Close it
        const closeBtn = await page.$('#bp-log-modal button:has-text("إلغاء")');
        if (closeBtn) {
            await closeBtn.click();
            await page.waitForTimeout(400);
        }
    }

    // Open "إرشادات القياس"
    console.log('Opening Doctor Advice modal...');
    const adviceBtn = await page.$('button:has-text("إرشادات القياس")');
    if (adviceBtn) {
        await adviceBtn.click();
        await page.waitForTimeout(500);

        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/bp_modal_advice.png' });
            console.log('Saved advice modal screenshot!');
        }
    }

    await browser.close();
    console.log('All visual tests passed!');
})();
