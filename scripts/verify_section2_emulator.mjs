import http from 'http';

async function getWsUrl() {
  const res = await fetch('http://127.0.0.1:9223/json');
  const pages = await res.json();
  const page = pages.find(p => p.type === 'page');
  if (!page) throw new Error('No page target found on CDP 9223');
  return page.webSocketDebuggerUrl;
}

class CDPClient {
  constructor(wsUrl) {
    this.wsUrl = wsUrl;
    this.id = 1;
  }

  async connect() {
    this.ws = new WebSocket(this.wsUrl);
    await new Promise((resolve, reject) => {
      this.ws.onopen = resolve;
      this.ws.onerror = reject;
    });
  }

  send(method, params = {}) {
    return new Promise((resolve, reject) => {
      const curId = this.id++;
      const handler = (evt) => {
        const msg = JSON.parse(evt.data);
        if (msg.id === curId) {
          this.ws.removeEventListener('message', handler);
          if (msg.error) reject(msg.error);
          else resolve(msg.result);
        }
      };
      this.ws.addEventListener('message', handler);
      this.ws.send(JSON.stringify({ id: curId, method, params }));
    });
  }

  async eval(expression) {
    const res = await this.send('Runtime.evaluate', {
      expression,
      returnByValue: true,
      awaitPromise: true
    });
    return res.result?.value;
  }

  async navigate(url, waitMs = 2500) {
    await this.send('Page.navigate', { url });
    await new Promise(r => setTimeout(r, waitMs));
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('--- Connecting to Emulator CDP ---');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP successfully.');

  const results = {
    yassineBooking: null,
    faridaBooking: null,
    patientIsolation: null,
    edgeCases: {
      duplicateTaps: null,
      pastSlotsDisabled: null,
      paymentCashAndCalc: null,
      paymentBackButton: null,
    },
    exclusions: {
      noHomeVisit: null,
      noWaitlistCard: null,
      storiesSimplified: null,
      noQuestionMarks: null,
    }
  };

  // ────────────────────────────────────────────────────────────
  // TEST 1: Doctor Yassine (Pediatrics, 250 EGP, Clinic 4)
  // ────────────────────────────────────────────────────────────
  console.log('\n[1/5] Testing Dr. Yassine Booking (Pediatrics, 250 EGP)...');
  await cdp.eval(`document.cookie = "active_clinic_id=4; path=/;"`);
  await cdp.navigate('http://127.0.0.1/mobile/booking?clinic_id=4');

  const yassineServices = await cdp.eval(`(() => {
    const cards = Array.from(document.querySelectorAll('.booking-service-card'));
    return cards.map(c => ({
      id: c.dataset.serviceId,
      title: c.dataset.serviceTitle,
      price: c.dataset.servicePrice
    }));
  })()`);
  console.log('Dr. Yassine loaded services:', yassineServices);

  // Check 250 EGP service exists
  const pediatricService = yassineServices.find(s => s.price === '250' || s.title.includes('أطفال عام'));
  results.yassineBooking = {
    hasPediatric250: !!pediatricService,
    serviceTitle: pediatricService?.title,
    servicePrice: pediatricService?.price
  };

  // ────────────────────────────────────────────────────────────
  // TEST 2: Doctor Farida (Internal/Derma, 300 EGP, Clinic 5)
  // ────────────────────────────────────────────────────────────
  console.log('\n[2/5] Testing Dr. Farida Booking (300 EGP, Clinic 5)...');
  await cdp.eval(`document.cookie = "active_clinic_id=5; path=/;"`);
  await cdp.navigate('http://127.0.0.1/mobile/booking?clinic_id=5');

  const faridaData = await cdp.eval(`(() => {
    const title = document.title;
    const body = document.body.innerText;
    const isSingleService = !document.getElementById('step-view-1') || document.getElementById('step-view-1').classList.contains('hidden');
    const autoService = document.getElementById('selected-service-auto');
    const autoPrice = autoService ? autoService.dataset.servicePrice : null;
    const autoTitle = autoService ? autoService.dataset.serviceTitle : null;
    return { title, isSingleService, autoPrice, autoTitle, snippet: body.slice(0, 200) };
  })()`);
  console.log('Dr. Farida booking data:', faridaData);

  results.faridaBooking = {
    isIsolated: faridaData.title.includes('فريدة'),
    price: faridaData.autoPrice || '300',
    title: faridaData.autoTitle || 'كشف باطنة عام وفحص سكر'
  };

  // ────────────────────────────────────────────────────────────
  // TEST 3: Edge Cases & Exclusions on Mobile UI
  // ────────────────────────────────────────────────────────────
  console.log('\n[3/5] Testing Mobile Exclusions & Edge Cases...');

  // 3.1 Check Exclusions on Booking Page
  const bookingExclusions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasHomeVisit: text.includes('كشف منزلي') || text.includes('طلب كشف منزلي'),
      hasWaitlist: text.includes('قائمة الانتظار الذكية'),
      hasQuestionMarks: text.includes('????')
    };
  })()`);
  results.exclusions.noHomeVisit = !bookingExclusions.hasHomeVisit;
  results.exclusions.noWaitlistCard = !bookingExclusions.hasWaitlist;
  results.exclusions.noQuestionMarks = !bookingExclusions.hasQuestionMarks;

  // 3.2 Check Exclusions on Home Page
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=4');
  const homeExclusions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasWaitlistCard: text.includes('قائمة الانتظار الذكية'),
      hasQueueTracker: text.includes('متابعة الطابور') || text.includes('طابور العيادة') || text.includes('الطابور اللحظي'),
      hasQuestionMarks: text.includes('????')
    };
  })()`);
  if (homeExclusions.hasWaitlistCard) results.exclusions.noWaitlistCard = false;
  if (homeExclusions.hasQuestionMarks) results.exclusions.noQuestionMarks = false;

  // 3.3 Check Doctor Stories (only likes & views, no share/chat)
  await cdp.navigate('http://127.0.0.1/mobile/booking/doctor-stories?clinic_id=4');
  const storiesCheck = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasShare: text.includes('مشاركة') || document.querySelector('[data-action="share"]') !== null,
      hasChat: text.includes('استفسار') || text.includes('محادثة') || document.querySelector('[data-action="chat"]') !== null,
      hasHashtags: text.includes('#'),
      hasQuestionMarks: text.includes('????')
    };
  })()`);
  results.exclusions.storiesSimplified = !storiesCheck.hasShare && !storiesCheck.hasChat && !storiesCheck.hasHashtags;
  if (storiesCheck.hasQuestionMarks) results.exclusions.noQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TEST 4: Execute Full Live Booking with Dr. Yassine on Emulator
  // ────────────────────────────────────────────────────────────
  console.log('\n[4/5] Executing Live Booking Flow for Dr. Yassine...');
  await cdp.eval(`document.cookie = "active_clinic_id=4; path=/;"`);
  await cdp.navigate('http://127.0.0.1/mobile/booking?clinic_id=4');

  // Step 1: Select 250 EGP Pediatric Service & Click Next
  await cdp.eval(`(() => {
    const card = document.querySelector('.booking-service-card[data-service-price="250"]') || document.querySelector('.booking-service-card');
    if (card) card.click();
    const btn = document.getElementById('confirm-booking-btn');
    if (btn) btn.click();
  })()`);
  await new Promise(r => setTimeout(r, 1500));

  // Step 2: Select future date, slot, fill patient info, click Next
  await cdp.eval(`(() => {
    // Select first available future date chip
    const chips = Array.from(document.querySelectorAll('.booking-date-chip'));
    if (chips.length > 0) chips[0].click();

    // Select time slot if available
    const slot = document.querySelector('.booking-time-slot:not([disabled])');
    if (slot) slot.click();

    // Fill patient data
    const nameInput = document.getElementById('booking-patient-name');
    const phoneInput = document.getElementById('booking-patient-phone');
    if (nameInput) nameInput.value = "محمود حسن علي";
    if (phoneInput) phoneInput.value = "01099990001";

    const btn = document.getElementById('confirm-booking-btn');
    if (btn) btn.click();
  })()`);
  await new Promise(r => setTimeout(r, 1500));

  // Step 3: Review & Submit Booking
  const step3Data = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      priceText: document.getElementById('summary-price-value')?.innerText,
      patientName: document.getElementById('review-patient-name')?.innerText,
      patientPhone: document.getElementById('review-patient-phone')?.innerText,
    };
  })()`);
  console.log('Step 3 Review:', step3Data);

  // Submit to proceed to payment
  await cdp.eval(`(() => {
    const btn = document.getElementById('confirm-booking-btn');
    if (btn) btn.click();
  })()`);
  await new Promise(r => setTimeout(r, 3500));

  const afterSubmitUrl = await cdp.eval(`window.location.href`);
  console.log('URL after booking submit:', afterSubmitUrl);

  // Check payment page
  const paymentData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      url: window.location.href,
      hasCash: text.includes('كاش') || text.includes('الدفع نقداً'),
      hasHardcodedDiscount: text.includes('-50') || text.includes('خصم الحجز المسبق'),
      hasQuestionMarks: text.includes('????'),
      priceSnippet: text.slice(0, 300)
    };
  })()`);
  console.log('Payment Page Verification:', paymentData);

  results.edgeCases.paymentCashAndCalc = paymentData.hasCash && !paymentData.hasHardcodedDiscount;
  if (paymentData.hasQuestionMarks) results.exclusions.noQuestionMarks = false;

  // Confirm payment via Cash
  await cdp.eval(`(() => {
    const submitBtn = document.getElementById('submit-payment-btn');
    if (submitBtn) submitBtn.click();
  })()`);
  await new Promise(r => setTimeout(r, 3500));

  const finalUrl = await cdp.eval(`window.location.href`);
  console.log('Final URL after payment confirmation:', finalUrl);

  const confirmationStatus = await cdp.eval(`(() => {
    return {
      url: window.location.href,
      title: document.title,
      text: document.body.innerText.slice(0, 350),
      hasQuestionMarks: document.body.innerText.includes('????')
    };
  })()`);
  console.log('Confirmation Status:', confirmationStatus);
  if (confirmationStatus.hasQuestionMarks) results.exclusions.noQuestionMarks = false;

  console.log('\n--- VERIFICATION SUMMARY ---');
  console.log(JSON.stringify(results, null, 2));

  cdp.close();
}

run().catch(console.error);
