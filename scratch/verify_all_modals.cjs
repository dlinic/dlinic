const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/home/mosaber/.local/bin/google-chrome',
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    await page.setViewportSize({ width: 1440, height: 960 });

    console.log('1. Navigating to family-members page...');
    await page.goto('http://127.0.0.1:8000/mobile/profile/family-members', { waitUntil: 'networkidle' });
    await page.waitForTimeout(600);

    const phone = await page.$('#phone-simulator-shell');

    // Test 1: Add Family Member Button
    console.log('2. Testing Add Family Member button click...');
    await page.click('#btn-add-family-member-top');
    await page.waitForTimeout(400);
    const isAddOpen = await page.evaluate(() => {
        const m = document.getElementById('add-family-member-modal');
        return m && !m.classList.contains('hidden');
    });
    console.log('Add modal is open:', isAddOpen);
    if (phone) {
        await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/test_add_modal_opened.png' });
    }
    // Close Add modal
    await page.evaluate(() => window.closeAddFamilyMemberModal && window.closeAddFamilyMemberModal());
    await page.waitForTimeout(300);

    // Test 2: 3-dots button click on Fatima
    console.log('3. Testing 3-dots button click...');
    const threeDotsBtn = await page.$('button[title="خيارات وإدارة التابع"]');
    if (threeDotsBtn) {
        await threeDotsBtn.click();
        await page.waitForTimeout(400);
        const isActionsOpen = await page.evaluate(() => {
            const m = document.getElementById('member-actions-modal');
            return m && !m.classList.contains('hidden');
        });
        console.log('3-dots actions modal is open:', isActionsOpen);
        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/test_3dots_modal_opened.png' });
        }
        await page.evaluate(() => window.closeMemberActionsModal && window.closeMemberActionsModal());
        await page.waitForTimeout(300);
    }

    // Test 3: Prescription button click
    console.log('4. Testing "عرض الروشتة" button click...');
    const rxBtn = await page.$('button:has-text("عرض الروشتة")');
    if (rxBtn) {
        await rxBtn.click();
        await page.waitForTimeout(400);
        const isRxOpen = await page.evaluate(() => {
            const m = document.getElementById('prescription-preview-modal');
            return m && !m.classList.contains('hidden');
        });
        console.log('Prescription preview modal is open:', isRxOpen);
        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/test_prescription_modal_opened.png' });
        }
        await page.evaluate(() => window.closePrescriptionPreviewModal && window.closePrescriptionPreviewModal());
        await page.waitForTimeout(300);
    }

    // Test 4: Appointment details click on Youssef
    console.log('5. Testing Appointment "تفاصيل" button click...');
    const apptBtn = await page.$('button:has-text("تفاصيل")');
    if (apptBtn) {
        await apptBtn.click();
        await page.waitForTimeout(400);
        const isApptOpen = await page.evaluate(() => {
            const m = document.getElementById('family-appointment-modal');
            return m && !m.classList.contains('hidden');
        });
        console.log('Appointment modal is open:', isApptOpen);
        if (phone) {
            await phone.screenshot({ path: '/home/mosaber/.gemini/antigravity/brain/fb1f7ecb-74ad-415e-94b0-8fe452e11e47/scratch/test_appointment_modal_opened.png' });
        }
    }

    await browser.close();
    console.log('All tests finished successfully!');
})();
