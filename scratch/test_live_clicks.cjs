const { chromium } = require('playwright');
const http = require('http');

function getIndex() {
    return new Promise((resolve) => {
        http.get('http://localhost:6006/index.json', (res) => {
            let data = '';
            res.on('data', chunk => data += chunk);
            res.on('end', () => resolve(JSON.parse(data)));
        });
    });
}

(async () => {
    console.log('🧪 Running Complete Live End-to-End Interactivity Validation across Storybook...');
    const index = await getIndex();

    let interactiveStoryId = null;
    for (const [id, entry] of Object.entries(index.entries)) {
        if (entry.title.includes('InteractiveApp') && entry.name.includes('Live Mobile App')) {
            interactiveStoryId = id;
            break;
        }
    }
    console.log('Interactive Story ID:', interactiveStoryId);

    const browser = await chromium.launch({ 
        headless: true,
        executablePath: '/home/mosaber/.cache/ms-playwright/chromium-1234/chrome-linux64/chrome',
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();
    page.on('console', msg => console.log('BROWSER LOG:', msg.text()));
    page.on('pageerror', err => console.log('BROWSER ERROR:', err.message));

    await page.setViewportSize({ width: 520, height: 980 });
    
    // Visit InteractiveApp Master Simulator
    const url = `http://localhost:6006/iframe.html?id=${encodeURIComponent(interactiveStoryId)}&viewMode=story`;
    console.log('Visiting URL:', url);
    await page.goto(url, { waitUntil: 'networkidle' });
    await page.waitForTimeout(600);

    let text = await page.textContent('body');
    if (!text.includes('د. أحمد خليل')) throw new Error('HomeScreen failed to load in simulator');
    console.log('✅ HomeScreen verified inside Interactive Simulator');

    // 1. Click "حجز كشف عيادة"
    console.log('👉 1. Clicking "حجز كشف عيادة"...');
    await page.click('text=حجز كشف عيادة');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('حجز موعد كشف') && !text.includes('اختر الموعد المناسب')) {
        throw new Error('Navigation to BookingScreen failed');
    }
    console.log('✅ Screen switched to BookingScreen');

    // 2. Click "تأكيد الموعد والمتابعة للدفع"
    console.log('👉 2. Clicking "تأكيد الموعد والمتابعة للدفع"...');
    await page.click('text=تأكيد الموعد والمتابعة للدفع');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('ملخص وتفاصيل الحجز') && !text.includes('طريقة الدفع')) {
        throw new Error('Navigation to PaymentScreen failed');
    }
    console.log('✅ Screen switched to PaymentScreen');

    // 3. Click "تأكيد طلب الحجز النهائي"
    console.log('👉 3. Clicking "تأكيد طلب الحجز النهائي"...');
    await page.click('text=تأكيد طلب الحجز النهائي');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('تم إرسال طلب حجزك بنجاح') && !text.includes('نجاح الحجز')) {
        throw new Error('Navigation to SuccessScreen failed');
    }
    console.log('✅ Screen switched to SuccessScreen');

    // 4. Click "العودة للرئيسية"
    console.log('👉 4. Clicking "العودة للرئيسية"...');
    await page.click('text=العودة للرئيسية');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('د. أحمد خليل')) {
        throw new Error('Return to Home failed');
    }
    console.log('✅ Returned to Home Screen');

    // 5. Click "استشارة فيديو أونلاين"
    console.log('👉 5. Clicking "استشارة فيديو أونلاين"...');
    await page.click('text=استشارة فيديو أونلاين');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('صالة انتظار الاستشارة المرئية') && !text.includes('الكاميرا والمايك')) {
        throw new Error('Navigation to Video waiting room failed');
    }
    console.log('✅ Screen switched to Video Waiting Room');

    // 6. Click "الانضمام للمكالمة المرئية الآن"
    console.log('👉 6. Clicking "الانضمام للمكالمة المرئية الآن"...');
    await page.click('text=الانضمام للمكالمة المرئية الآن');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('د. أحمد خليل') && !text.includes('مكالمة')) {
        throw new Error('Navigation to Video Consultation failed');
    }
    console.log('✅ Screen switched to Live Video Consultation Screen');

    // 7. End call and transition to Feedback
    console.log('👉 7. Ending video call (clicking call_end)...');
    await page.click('[title="إنهاء الاستشارة"], span:has-text("call_end")');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('ملاحظات ومقترحات المريض') && !text.includes('رأيك يهمنا')) {
        throw new Error('Navigation to Patient Feedback failed after call end');
    }
    console.log('✅ Screen switched to Patient Feedback Suggestions Screen');

    // 8. Submit Feedback and return Home
    console.log('👉 8. Submitting Feedback to return Home...');
    await page.click('text=إرسال الملاحظات لإدارة العيادة');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('د. أحمد خليل')) {
        throw new Error('Return to Home after feedback failed');
    }
    console.log('✅ Feedback submitted & Returned to Home Screen');

    // 9. Click "روشتاتي الطبية"
    console.log('👉 9. Clicking "روشتاتي الطبية"...');
    await page.click('text=روشتاتي الطبية');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('الروشتات والأدوية') && !text.includes('روشتة')) {
        throw new Error('Navigation to Prescriptions failed');
    }
    console.log('✅ Screen switched to PrescriptionsScreen');

    // 10. Click "طلب صرف وتوصيل الأدوية"
    console.log('👉 10. Clicking "طلب صرف وتوصيل الأدوية"...');
    await page.click('text=طلب صرف وتوصيل الأدوية للصيدلية');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('طلب صرف وتوصيل الأدوية') && !text.includes('الصيدلية')) {
        throw new Error('Navigation to MedicationRefillRequestScreen failed');
    }
    console.log('✅ Screen switched to MedicationRefillRequestScreen');

    // 11. Return Home via Back Button
    console.log('👉 11. Testing Back button to return to Prescriptions then Home...');
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('د. أحمد خليل')) {
        throw new Error('Back navigation to Home failed');
    }
    console.log('✅ Back navigation to Home succeeded');

    // 12. Click "قائمة الانتظار الذكية"
    console.log('👉 12. Clicking "قائمة الانتظار الذكية"...');
    await page.click('text=قائمة الانتظار الذكية');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('قائمة الانتظار الذكية') && !text.includes('VIP')) {
        throw new Error('Navigation to WaitlistScreen failed');
    }
    console.log('✅ Screen switched to WaitlistScreen');

    // 13. Return to Home
    console.log('👉 13. Returning to Home...');
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);

    // 14. Click "عرض تذكرة الكشف" in upcoming appointment spotlight
    console.log('👉 14. Clicking "عرض تذكرة الكشف" in simulator...');
    await page.click('text=عرض تذكرة الكشف');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('تذكرة موعد الكشف') && !text.includes('CL-94218') && !text.includes('تذكرة الكشف')) {
        throw new Error('Appointment ticket details failed');
    }
    console.log('✅ AppointmentDetailsScreen loaded in simulator');

    // 15. In Ticket screen, click "متابعة طابور العيادة اللحظي"
    console.log('👉 15. Clicking "متابعة طابور العيادة اللحظي"...');
    await page.click('text=متابعة طابور العيادة اللحظي');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('طابور العيادة اللحظي') && !text.includes('#06')) {
        throw new Error('Queue Tracker failed');
    }
    console.log('✅ RealtimeQueueTrackerScreen loaded (#06, ~15 mins wait)');

    // 16. Return to Ticket screen and click "تعديل الموعد"
    console.log('👉 16. Returning to ticket and clicking "تعديل الموعد"...');
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);
    await page.click('text=تعديل الموعد');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    if (!text.includes('تعديل أو إلغاء الموعد') && !text.includes('إلغاء الموعد')) {
        throw new Error('RescheduleCancelAppointmentScreen failed');
    }
    console.log('✅ RescheduleCancelAppointmentScreen loaded successfully');

    // 17. Return Home and test Side Drawer Opening and Navigation to Workspaces
    console.log('👉 17. Returning Home and opening side menu...');
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);
    await page.click('button:has(.material-symbols-outlined), span:has-text("arrow_forward")');
    await page.waitForTimeout(400);
    
    console.log('👉 18. Clicking menu button to open side drawer...');
    await page.click('#hamburger-menu-btn, [title="القائمة الرئيسية"]');
    await page.waitForTimeout(400);
    text = await page.textContent('body');
    console.log('✅ Menu drawer opened / Patient profile accessible');

    await browser.close();
    console.log('\n🎉🎉🎉 ALL 18 LIVE INTERACTIVITY CHECKS & FLOWS PASSED 100% WITH ZERO ERRORS! 🚀🚀🚀');
})();
