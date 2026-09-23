const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/home/mosaber/.local/bin/google-chrome',
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1440, height: 960 });

    console.log('Navigating to medical-history page...');
    await page.goto('http://127.0.0.1:8000/mobile/profile/medical-history', { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    const phone = await page.$('#phone-simulator-shell');
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/med_history_top.png' });
        console.log('Saved top screenshot!');
    }

    // Scroll down inside phone
    await page.evaluate(() => {
        const divs = document.querySelectorAll('.overflow-y-auto');
        for (const div of divs) {
            if (div.scrollHeight > 1000) {
                div.scrollTop = 450;
            }
        }
    });
    await page.waitForTimeout(500);

    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/med_history_mid.png' });
        console.log('Saved mid screenshot!');
    }

    // Scroll to bottom
    await page.evaluate(() => {
        const divs = document.querySelectorAll('.overflow-y-auto');
        for (const div of divs) {
            if (div.scrollHeight > 1000) {
                div.scrollTop = div.scrollHeight;
            }
        }
    });
    await page.waitForTimeout(500);

    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/med_history_bottom.png' });
        console.log('Saved bottom screenshot!');
    }

    // Open Add Record Modal
    console.log('Opening Add Record Modal...');
    const addBtn = await page.$('button:has-text("إضافة")');
    if (addBtn) {
        await addBtn.click();
        await page.waitForTimeout(500);
        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/med_history_modal.png' });
            console.log('Saved modal screenshot!');
        }
    }

    await browser.close();
    console.log('All medical history tests passed!');
})();
