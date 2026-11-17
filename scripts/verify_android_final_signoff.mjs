import http from 'node:http';
import WebSocket from 'ws';

async function getWsUrl() {
  return new Promise((resolve, reject) => {
    http.get('http://127.0.0.1:9223/json', (res) => {
      let data = '';
      res.on('data', chunk => data += chunk);
      res.on('end', () => {
        try {
          const list = JSON.parse(data);
          if (list.length > 0 && list[0].webSocketDebuggerUrl) {
            resolve(list[0].webSocketDebuggerUrl);
          } else {
            reject(new Error('No inspectable WebView target found on port 9223'));
          }
        } catch (e) {
          reject(e);
        }
      });
    }).on('error', reject);
  });
}

class CDPClient {
  constructor(wsUrl) {
    this.wsUrl = wsUrl;
    this.ws = null;
    this.msgId = 1;
    this.pending = new Map();
    this.consoleLogs = [];
  }

  async connect() {
    return new Promise((resolve, reject) => {
      this.ws = new WebSocket(this.wsUrl);
      this.ws.on('open', async () => {
        await this.send('Console.enable');
        await this.send('Page.enable');
        await this.send('Performance.enable');
        resolve();
      });
      this.ws.on('message', (raw) => {
        const msg = JSON.parse(raw);
        if (msg.method === 'Console.messageAdded') {
          this.consoleLogs.push(msg.params.message);
        }
        if (msg.id && this.pending.has(msg.id)) {
          const { resolve, reject } = this.pending.get(msg.id);
          this.pending.delete(msg.id);
          if (msg.error) reject(msg.error);
          else resolve(msg.result);
        }
      });
      this.ws.on('error', reject);
    });
  }

  async send(method, params = {}) {
    const id = this.msgId++;
    return new Promise((resolve, reject) => {
      this.pending.set(id, { resolve, reject });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }

  async eval(expression) {
    const res = await this.send('Runtime.evaluate', {
      expression,
      returnByValue: true,
      awaitPromise: true
    });
    return res?.result?.value;
  }

  async navigate(url, waitMs = 2500) {
    await this.send('Page.navigate', { url });
    await new Promise(r => setTimeout(r, waitMs));
  }

  async getPerformanceMetrics() {
    const res = await this.send('Performance.getMetrics');
    const metrics = {};
    for (const m of res.metrics || []) {
      metrics[m.name] = m.value;
    }
    return {
      jsHeapUsedMB: ((metrics.JSHeapUsedSize || 0) / (1024 * 1024)).toFixed(2),
      jsHeapTotalMB: ((metrics.JSHeapTotalSize || 0) / (1024 * 1024)).toFixed(2),
      domNodes: metrics.Nodes || 0,
      layoutCount: metrics.LayoutCount || 0
    };
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('=== [1/5] Connecting to Emulator-5554 CDP (Port 9223) ===');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP successfully.');

  const report = {
    multiDoctorRigor: {},
    multiPatientRigor: {},
    crossTenantAntiIdor: {},
    zeroQuestionMarksGlobal: true,
    performanceMetrics: {},
    consoleErrorAudit: { fatalErrorsCount: 0, errors: [] }
  };

  const initialMetrics = await cdp.getPerformanceMetrics();
  console.log('Initial Performance Metrics:', initialMetrics);

  // ────────────────────────────────────────────────────────────
  // PHASE 1: Multi-Doctor Navigation & Isolation (Clinic 4 vs Clinic 5)
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [2/5] Testing Multi-Doctor Navigation & Isolation ===');

  // Authenticate as Doctor 1 (Dr. Yassin El Sherif - Clinic 4)
  console.log('Authenticating Doctor 1 (Dr. Yassin El Sherif - Clinic 4)...');
  await cdp.navigate('http://127.0.0.1/mobile/login?role=doctor&clinic_id=4');
  await cdp.eval(`(async () => {
    localStorage.clear();
    sessionStorage.clear();
    document.cookie.split(";").forEach(c => {
      document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
    });
    const res = await fetch('/api/v1/auth/staff-login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ phone: '01011111111', password: 'Password123', clinic_id: 4 })
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('myclinic_auth_token', data.token);
      localStorage.setItem('myclinic_auth_guard', 'staff');
      localStorage.setItem('myclinic_clinic_id', '4');
      localStorage.setItem('myclinic_user_type', 'staff');
      await fetch('/api/v1/auth/session', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + data.token },
        credentials: 'same-origin',
        body: JSON.stringify({ token: data.token, clinic_id: 4, guard: 'staff' })
      });
    }
    return data;
  })()`);

  // Doctor 1 Dashboard
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=4');
  const doc1Dash = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      title: document.title,
      hasDoctorName: text.includes('ياسين') || text.includes('أطفال'),
      hasKpi: text.includes('كشوفات') || text.includes('طابور') || text.includes('اليوم') || text.includes('حالات'),
      snippet: text.slice(0, 180).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 1 Dashboard:', doc1Dash);

  // Doctor 1 Queue
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/queue-manager?clinic_id=4');
  const doc1Queue = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasLiveQueue: text.includes('الطابور') || text.includes('الكشف') || text.includes('الانتظار'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 1 Queue:', doc1Queue);

  // Doctor 1 Chat Inbox
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/chat-inbox?clinic_id=4');
  const doc1Chat = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasInbox: text.includes('المحادثات') || text.includes('محادثات') || text.includes('استشارات') || text.includes('الشات') || text.includes('الرسائل'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 1 Chat Inbox:', doc1Chat);

  // Doctor 1 Prescriptions
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/prescriptions?clinic_id=4');
  const doc1Prescriptions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasPrescription: text.includes('الروشتات') || text.includes('روشتة') || text.includes('حساسية الصدر'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 1 Prescriptions:', doc1Prescriptions);

  report.multiDoctorRigor.doctor1_yassin = {
    dashboardVerified: doc1Dash.hasDoctorName && !doc1Dash.hasQM,
    queueVerified: doc1Queue.hasLiveQueue && !doc1Queue.hasQM,
    chatVerified: doc1Chat.hasInbox && !doc1Chat.hasQM,
    prescriptionsVerified: doc1Prescriptions.hasPrescription && !doc1Prescriptions.hasQM,
    zeroQM: !doc1Dash.hasQM && !doc1Queue.hasQM && !doc1Chat.hasQM && !doc1Prescriptions.hasQM
  };

  // Authenticate as Doctor 2 (Dr. Farida El Menshawy - Clinic 5)
  console.log('\nAuthenticating Doctor 2 (Dr. Farida El Menshawy - Clinic 5)...');
  await cdp.navigate('http://127.0.0.1/mobile/login?role=doctor&clinic_id=5');
  await cdp.eval(`(async () => {
    localStorage.clear();
    sessionStorage.clear();
    document.cookie.split(";").forEach(c => {
      document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
    });
    const res = await fetch('/api/v1/auth/staff-login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ phone: '01022222222', password: 'Password123', clinic_id: 5 })
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('myclinic_auth_token', data.token);
      localStorage.setItem('myclinic_auth_guard', 'staff');
      localStorage.setItem('myclinic_clinic_id', '5');
      localStorage.setItem('myclinic_user_type', 'staff');
      await fetch('/api/v1/auth/session', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + data.token },
        credentials: 'same-origin',
        body: JSON.stringify({ token: data.token, clinic_id: 5, guard: 'staff' })
      });
    }
    return data;
  })()`);

  // Doctor 2 Dashboard
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=5');
  const doc2Dash = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      title: document.title,
      hasDoctorName: text.includes('فريدة') || text.includes('جلدية') || text.includes('باطنة'),
      snippet: text.slice(0, 180).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 2 Dashboard:', doc2Dash);

  // Doctor 2 Queue
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/queue-manager?clinic_id=5');
  const doc2Queue = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasLiveQueue: text.includes('الطابور') || text.includes('الكشف') || text.includes('الانتظار'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 2 Queue:', doc2Queue);

  // Doctor 2 Chat Inbox
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/chat-inbox?clinic_id=5');
  const doc2Chat = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasInbox: text.includes('المحادثات') || text.includes('محادثات') || text.includes('استشارات') || text.includes('الشات') || text.includes('الرسائل'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 2 Chat Inbox:', doc2Chat);

  // Doctor 2 Prescriptions
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/prescriptions?clinic_id=5');
  const doc2Prescriptions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasPrescription: text.includes('الروشتات') || text.includes('روشتة') || text.includes('التهاب الجلد'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Doctor 2 Prescriptions:', doc2Prescriptions);

  report.multiDoctorRigor.doctor2_farida = {
    dashboardVerified: doc2Dash.hasDoctorName && !doc2Dash.hasQM,
    queueVerified: doc2Queue.hasLiveQueue && !doc2Queue.hasQM,
    chatVerified: doc2Chat.hasInbox && !doc2Chat.hasQM,
    prescriptionsVerified: doc2Prescriptions.hasPrescription && !doc2Prescriptions.hasQM,
    zeroQM: !doc2Dash.hasQM && !doc2Queue.hasQM && !doc2Chat.hasQM && !doc2Prescriptions.hasQM
  };

  // ────────────────────────────────────────────────────────────
  // PHASE 2: Multi-Patient Navigation & Tenant Isolation (Clinic 4 vs Clinic 5)
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [3/5] Testing Multi-Patient Navigation & Tenant Isolation ===');

  // Authenticate Patient 1 (Clinic 4 - Mahmoud Hassan Ali)
  console.log('Authenticating Patient 1 (Clinic 4: Mahmoud Hassan Ali)...');
  await cdp.navigate('http://127.0.0.1/mobile/login?role=patient&clinic_id=4');
  await cdp.eval(`(async () => {
    localStorage.clear();
    sessionStorage.clear();
    document.cookie.split(";").forEach(c => {
      document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
    });
    const res = await fetch('/api/v1/auth/patient-login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ phone: '01099990001', password: 'Password123', clinic_id: 4 })
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('myclinic_auth_token', data.token);
      localStorage.setItem('myclinic_auth_guard', 'patient');
      localStorage.setItem('myclinic_clinic_id', '4');
      localStorage.setItem('myclinic_user_type', 'patient');
      await fetch('/api/v1/auth/session', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + data.token },
        credentials: 'same-origin',
        body: JSON.stringify({ token: data.token, clinic_id: 4, guard: 'patient' })
      });
    }
    return data;
  })()`);

  // Patient 1 Full Journey (Clinic 4)
  console.log('Navigating Patient 1 through Clinic 4 journey...');
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=4');
  const pat1Home = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasPediatricDoctor: text.includes('ياسين') || text.includes('أطفال'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Home:', pat1Home);

  await cdp.navigate('http://127.0.0.1/mobile/booking?clinic_id=4');
  const pat1Booking = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasPediatricServices: text.includes('أطفال') || text.includes('نمو') || text.includes('تطعيمات'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Booking:', pat1Booking);

  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=4');
  const pat1Prescriptions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasPrescription: text.includes('حساسية الصدر للأطفال') || text.includes('روشتة'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Prescriptions:', pat1Prescriptions);

  await cdp.navigate('http://127.0.0.1/mobile/profile/lab-reports?clinic_id=4');
  const pat1Labs = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasLab: text.includes('CBC') || text.includes('تحليل') || text.includes('البرج'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Labs:', pat1Labs);

  await cdp.navigate('http://127.0.0.1/mobile/telehealth/chat?clinic_id=4');
  const pat1Chat = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasDoctorName: text.includes('ياسين'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Chat:', pat1Chat);

  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=4');
  const pat1Store = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const cards = document.querySelectorAll('.store-product-item');
    return {
      hasQM: text.includes('????'),
      productCount: cards.length,
      hasPediatricProducts: text.includes('استنشاق') || text.includes('نيبولايزر') || text.includes('ميزان حرارة') || text.includes('فيتامين'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 1 Store:', pat1Store);

  report.multiPatientRigor.patient1_clinic4 = {
    homeVerified: pat1Home.hasPediatricDoctor && !pat1Home.hasQM,
    bookingVerified: pat1Booking.hasPediatricServices && !pat1Booking.hasQM,
    prescriptionsVerified: pat1Prescriptions.hasPrescription && !pat1Prescriptions.hasQM,
    labsVerified: pat1Labs.hasLab && !pat1Labs.hasQM,
    chatVerified: pat1Chat.hasDoctorName && !pat1Chat.hasQM,
    storeVerified: pat1Store.hasPediatricProducts && !pat1Store.hasQM,
    zeroQM: !pat1Home.hasQM && !pat1Booking.hasQM && !pat1Prescriptions.hasQM && !pat1Labs.hasQM && !pat1Chat.hasQM && !pat1Store.hasQM
  };

  // Authenticate Patient 2 (Clinic 5 - Sara Khalil)
  console.log('\nAuthenticating Patient 2 (Clinic 5: Sara Khalil)...');
  await cdp.navigate('http://127.0.0.1/mobile/login?role=patient&clinic_id=5');
  await cdp.eval(`(async () => {
    localStorage.clear();
    sessionStorage.clear();
    document.cookie.split(";").forEach(c => {
      document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
    });
    const res = await fetch('/api/v1/auth/patient-login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
      },
      credentials: 'same-origin',
      body: JSON.stringify({ phone: '01099990001', password: 'Password123', clinic_id: 5 })
    });
    const data = await res.json();
    if (data.token) {
      localStorage.setItem('myclinic_auth_token', data.token);
      localStorage.setItem('myclinic_auth_guard', 'patient');
      localStorage.setItem('myclinic_clinic_id', '5');
      localStorage.setItem('myclinic_user_type', 'patient');
      await fetch('/api/v1/auth/session', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + data.token },
        credentials: 'same-origin',
        body: JSON.stringify({ token: data.token, clinic_id: 5, guard: 'patient' })
      });
    }
    return data;
  })()`);

  console.log('Navigating Patient 2 through Clinic 5 journey...');
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=5');
  const pat2Home = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasDermaDoctor: text.includes('فريدة') || text.includes('جلدية') || text.includes('باطنة'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 2 Home:', pat2Home);

  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=5');
  const pat2Store = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const cards = document.querySelectorAll('.store-product-item');
    return {
      hasQM: text.includes('????'),
      productCount: cards.length,
      hasDermaProducts: text.includes('السكر') || text.includes('شرائط') || text.includes('كريم مرطب') || text.includes('غسول'),
      excludesPediatric: !text.includes('نيبولايزر') && !text.includes('فيتامين د للأطفال'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 2 Store:', pat2Store);

  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=5');
  const pat2Prescriptions = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      hasQM: text.includes('????'),
      hasDermaPrescription: text.includes('التهاب الجلد') || text.includes('روشتة'),
      excludesClinic4Prescription: !text.includes('حساسية الصدر للأطفال'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Patient 2 Prescriptions:', pat2Prescriptions);

  report.multiPatientRigor.patient2_clinic5 = {
    homeVerified: pat2Home.hasDermaDoctor && !pat2Home.hasQM,
    storeVerified: pat2Store.hasDermaProducts && pat2Store.excludesPediatric && !pat2Store.hasQM,
    prescriptionsVerified: pat2Prescriptions.hasDermaPrescription && pat2Prescriptions.excludesClinic4Prescription && !pat2Prescriptions.hasQM,
    zeroQM: !pat2Home.hasQM && !pat2Store.hasQM && !pat2Prescriptions.hasQM
  };

  // ────────────────────────────────────────────────────────────
  // PHASE 3: Adversarial Cross-Tenant Anti-IDOR Deep Link Test
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [4/5] Testing Cross-Tenant Anti-IDOR Rejection ===');
  // Attempt to access Prescription 1 (Clinic 4) while in Clinic 5 session
  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions/1?clinic_id=5');
  const idorPrescriptionCheck = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      isBlocked: text.includes('403') || text.includes('404') || text.includes('غير مصرح') || text.includes('غير متاحة') || !text.includes('حساسية الصدر للأطفال'),
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Cross-Tenant Prescription IDOR Check:', idorPrescriptionCheck);

  // Attempt to access Appointment 10 (Clinic 4) from Clinic 5 session
  await cdp.navigate('http://127.0.0.1/mobile/booking/confirmation/10?clinic_id=5');
  const idorAppointmentCheck = await cdp.eval(`(() => {
    const text = document.body.innerText;
    return {
      isBlocked: text.includes('403') || text.includes('404') || text.includes('غير مصرح') || text.includes('غير موجود') || window.location.pathname !== '/mobile/booking/confirmation/10',
      snippet: text.slice(0, 150).replace(/\\n+/g, ' ')
    };
  })()`);
  console.log('Cross-Tenant Appointment IDOR Check:', idorAppointmentCheck);

  report.crossTenantAntiIdor = {
    foreignPrescriptionBlocked: idorPrescriptionCheck.isBlocked,
    foreignAppointmentBlocked: idorAppointmentCheck.isBlocked,
    strictEnforcementPassed: idorPrescriptionCheck.isBlocked && idorAppointmentCheck.isBlocked
  };

  // ────────────────────────────────────────────────────────────
  // PHASE 4: Memory & Performance Telemetry
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [5/5] Performance & Console Log Audit ===');
  const finalMetrics = await cdp.getPerformanceMetrics();
  console.log('Final Performance Metrics:', finalMetrics);

  report.performanceMetrics = {
    initial: initialMetrics,
    final: finalMetrics,
    memoryDeltaMB: (parseFloat(finalMetrics.jsHeapUsedMB) - parseFloat(initialMetrics.jsHeapUsedMB)).toFixed(2),
    isMemoryStable: parseFloat(finalMetrics.jsHeapUsedMB) < 100 // Well under 100MB
  };

  // Filter console logs for fatal runtime errors
  const fatalErrors = cdp.consoleLogs.filter(msg => msg.level === 'error' && !msg.text?.includes('favicon'));
  report.consoleErrorAudit.fatalErrorsCount = fatalErrors.length;
  report.consoleErrorAudit.errors = fatalErrors.map(e => e.text).slice(0, 5);

  const allChecksPassed = 
    report.multiDoctorRigor.doctor1_yassin.zeroQM &&
    report.multiDoctorRigor.doctor2_farida.zeroQM &&
    report.multiPatientRigor.patient1_clinic4.zeroQM &&
    report.multiPatientRigor.patient2_clinic5.zeroQM &&
    report.crossTenantAntiIdor.strictEnforcementPassed &&
    report.performanceMetrics.isMemoryStable;

  report.zeroQuestionMarksGlobal = 
    report.multiDoctorRigor.doctor1_yassin.zeroQM &&
    report.multiDoctorRigor.doctor2_farida.zeroQM &&
    report.multiPatientRigor.patient1_clinic4.zeroQM &&
    report.multiPatientRigor.patient2_clinic5.zeroQM;

  console.log('\n========================================');
  console.log('FINAL AUDIT SIGN-OFF REPORT:');
  console.log(JSON.stringify(report, null, 2));
  console.log('========================================');

  cdp.close();
}

run().catch(err => {
  console.error('Fatal Audit Error:', err);
  process.exit(1);
});
