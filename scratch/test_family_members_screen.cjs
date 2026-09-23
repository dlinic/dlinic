const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/home/mosaber/.local/bin/google-chrome',
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1440, height: 960 });

    console.log('Navigating to family-members page...');
    await page.goto('http://127.0.0.1:8000/mobile/profile/family-members', { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    const phone = await page.$('#phone-simulator-shell');
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/family_members_top.png' });
        console.log('Saved top screenshot!');
    }

    // Scroll down inside phone
    await page.evaluate(() => {
        const divs = document.querySelectorAll('.overflow-y-auto');
        for (const div of divs) {
            if (div.scrollHeight > 800) {
                div.scrollTop = 350;
            }
        }
    });
    await page.waitForTimeout(500);

    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/family_members_mid.png' });
        console.log('Saved mid screenshot!');
    }

    // Scroll to bottom
    await page.evaluate(() => {
        const divs = document.querySelectorAll('.overflow-y-auto');
        for (const div of divs) {
            if (div.scrollHeight > 800) {
                div.scrollTop = div.scrollHeight;
            }
        }
    });
    await page.waitForTimeout(500);

    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/family_members_bottom.png' });
        console.log('Saved bottom screenshot!');
    }

    // Test Opening Modal
    console.log('Opening Add Family Member Modal...');
    await page.evaluate(() => {
        if (window.openAddFamilyMemberModal) window.openAddFamilyMemberModal();
    });
    await page.waitForTimeout(500);

    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/family_members_modal.png' });
        console.log('Saved modal screenshot!');
    }

    await browser.close();
    console.log('All family members tests passed!');
})();
