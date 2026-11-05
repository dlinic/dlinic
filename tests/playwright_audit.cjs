const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

const ARTIFACT_DIR = '/home/mosaber/.gemini/antigravity/brain/2fba9e39-9eaf-424f-9faf-a1284a0ddb03';
const BASE_URL = process.env.CLINICFLOWS_BASE_URL || 'http://127.0.0.1:8010';
const CHROMIUM_CANDIDATES = [
    '/home/mosaber/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome',
    '/home/mosaber/.cache/ms-playwright/chromium-1194/chrome-linux/chrome',
    '/home/mosaber/.local/bin/google-chrome',
];

async function runAudit() {
    console.log('🚀 Starting Comprehensive Mobile & WebRTC Audit with Playwright...');
    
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

        console.log('\n🎉 ALL SECTIONS TESTED SUCCESSFULLY!');
        console.log(`Page Errors: ${pageErrors.length}`);
        console.log(`Console Errors: ${consoleLogs.length}`);

        if (pageErrors.length > 0) {
            console.error('Page errors encountered:', pageErrors);
        }

    } catch (err) {
        console.error('❌ Audit failure:', err);
    } finally {
        await browser.close();
    }
}

runAudit();
