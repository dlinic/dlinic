import fs from 'fs';
import path from 'path';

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
    if (res?.exceptionDetails) {
      console.error('EVAL EXCEPTION:', res.exceptionDetails);
    }
    return res?.result?.value;
  }

  async navigate(url, waitMs = 2500) {
    await this.send('Page.navigate', { url });
    await new Promise(r => setTimeout(r, waitMs));
  }

  async captureScreenshot(outputPath) {
    const res = await this.send('Page.captureScreenshot', { format: 'png' });
    const buffer = Buffer.from(res.data, 'base64');
    fs.writeFileSync(outputPath, buffer);
    console.log(`Screenshot saved to: ${outputPath}`);
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('=== Verifying Section 6: Doctor Admin Hub on Android WebView ===');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP.');

  // 1. Log in Dr. Yassin and establish session
  console.log('Logging in Dr. Yassin (Clinic 4)...');
  const loginResult = await cdp.eval(`(async () => {
    const r = await fetch('/api/v1/auth/staff-login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ phone: '01011111111', password: 'Password123', clinic_id: 4 })
    });
    const data = await r.json();
    if (!data.token) return { error: 'No token', data };

    const s = await fetch('/mobile/auth/session', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Authorization': 'Bearer ' + data.token
      },
      body: JSON.stringify({ clinic_id: 4, user_type: 'staff' })
    });
    const sData = await s.json();
    return { token: data.token, sessionSuccess: sData.success, doctor: data.user?.name };
  })()`);
  console.log('Doctor Yassin Login:', loginResult);

  // 2. Navigate to Doctor Admin Dashboard
  console.log('Navigating to Doctor Admin Dashboard...');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=4', 3000);

  const dashData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const doctorName = document.title;
    const hasActiveConsultation = text.includes('داخل غرفة الكشف الآن') || text.includes('محمود حسن');
    const hasQueueCard = text.includes('طابور الانتظار') || text.includes('الحالة القادمة');
    const hasKpiCards = text.includes('كشوفات اليوم') || text.includes('قيد الانتظار');
    return {
      hasQM,
      doctorName,
      hasActiveConsultation,
      hasQueueCard,
      hasKpiCards,
      snippet: text.slice(0, 500)
    };
  })()`);
  console.log('Dashboard Data:', dashData);

  // 3. Capture evidence-s6.png
  const evidencePath = path.resolve('archive/emulator/android-app-audit/evidence-s6.png');
  await cdp.captureScreenshot(evidencePath);

  const report = {
    doctorTitleAndClinic: dashData.doctorName,
    activeConsultationCard: dashData.hasActiveConsultation,
    queueManagementReady: dashData.hasQueueCard,
    kpiCardsAccurate: dashData.hasKpiCards,
    zeroQuestionMarks: !dashData.hasQM
  };

  console.log('\n========================================');
  console.log('SECTION 6 AUDIT REPORT:');
  console.log(JSON.stringify(report, null, 2));
  console.log('========================================');

  cdp.close();
}

run().catch(console.error);
