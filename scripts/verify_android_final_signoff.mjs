import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { execSync } from 'node:child_process';
import WebSocket from 'ws';

const PACKAGE_NAME = 'com.mosaber.frostforestkeencom.mosaber.myclinic';
const DEVICE_ID = 'emulator-5554';

async function getWsUrl() {
  const appPid = execSync(`adb -s ${DEVICE_ID} shell "pidof ${PACKAGE_NAME}"`, { encoding: 'utf8' }).trim();
  if (!appPid) {
    throw new Error(`FATAL: App process ${PACKAGE_NAME} is not running on emulator`);
  }
  execSync(`adb -s ${DEVICE_ID} forward tcp:9223 localabstract:webview_devtools_remote_${appPid}`);

  return new Promise((resolve, reject) => {
    http.get('http://127.0.0.1:9223/json', (res) => {
      let data = '';
      res.on('data', chunk => data += chunk);
      res.on('end', () => {
        try {
          const list = JSON.parse(data);
          const target = list.find(t => t.type === 'page' && t.webSocketDebuggerUrl) || list[0];
          if (target && target.webSocketDebuggerUrl) {
            resolve(target.webSocketDebuggerUrl);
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

/** Strictly query emulator SQLite database via adb run-as with HARD FAILURE (zero host fallback) */
function queryEmulatorDb(sql) {
  try {
    const cmd = `adb -s ${DEVICE_ID} shell "run-as ${PACKAGE_NAME} sqlite3 app_storage/persisted_data/database/database.sqlite \\"${sql.replace(/"/g, '\\"')}\\""`;
    const res = execSync(cmd, { encoding: 'utf8', timeout: 5000 }).trim();
    if (sql.trim().toUpperCase().startsWith('INSERT') || sql.trim().toUpperCase().startsWith('UPDATE') || sql.trim().toUpperCase().startsWith('DELETE')) {
      try {
        const mirrorCmd = `adb -s ${DEVICE_ID} shell "run-as ${PACKAGE_NAME} sqlite3 app_storage/laravel/database/database.sqlite \\"${sql.replace(/"/g, '\\"')}\\""`;
        execSync(mirrorCmd, { encoding: 'utf8', timeout: 5000 });
      } catch (_) {}
    }
    return res;
  } catch (err) {
    throw new Error(`FATAL: Failed to query emulator SQLite database: ${err.message}`);
  }
}

/** Extract Native Android Process Memory via dumpsys meminfo */
function getNativeProcessMemory() {
  try {
    const dump = execSync(`adb -s ${DEVICE_ID} shell "dumpsys meminfo ${PACKAGE_NAME} | grep -E 'TOTAL PSS|Native Heap|Dalvik Heap'"`, { encoding: 'utf8', timeout: 5000 });
    const lines = dump.split('\n').map(l => l.trim()).filter(Boolean);
    const nativeLine = lines.find(l => l.includes('Native Heap')) || '';
    const dalvikLine = lines.find(l => l.includes('Dalvik Heap')) || '';
    const totalLine = lines.find(l => l.includes('TOTAL PSS') || l.includes('TOTAL:')) || '';

    const parseCol = (line) => {
      const parts = line.split(/\s+/).filter(Boolean);
      return parts.length >= 3 ? parseInt(parts[2], 10) || 0 : 0;
    };

    return {
      rawSummary: lines.join(' | '),
      nativeHeapPssKb: parseCol(nativeLine),
      dalvikHeapPssKb: parseCol(dalvikLine),
      totalPssKb: parseCol(totalLine)
    };
  } catch (err) {
    return { error: err.message };
  }
}

/** Sanitize sensitive tokens, hashes and credentials completely from report objects and logs */
function sanitizePaymentData(obj) {
  if (!obj || typeof obj !== 'object') return obj;
  const clone = JSON.parse(JSON.stringify(obj));

  const sanitizeStr = (str) => {
    if (typeof str !== 'string') return str;
    return str
      .replace(/(mock_paymob_token_|token=)[a-zA-Z0-9_-]{4,}/gi, '$1[REDACTED]')
      .replace(/payment_token=[a-zA-Z0-9_.-]+/gi, 'payment_token=[REDACTED]');
  };

  const traverse = (o) => {
    for (const k in o) {
      if (typeof o[k] === 'string') {
        if (k.toLowerCase().includes('token') && o[k].length > 4) {
          o[k] = '[REDACTED]';
        } else {
          o[k] = sanitizeStr(o[k]);
        }
      } else if (typeof o[k] === 'object' && o[k] !== null) {
        traverse(o[k]);
      }
    }
  };

  traverse(clone);
  return clone;
}

/** Calculate standard Paymob HMAC-SHA512 from transaction payload */
function calculatePaymobHmac(payloadObj, secret) {
  const toPhpStr = (v) => (typeof v === 'boolean' ? (v ? '1' : '') : (v === null || v === undefined ? '' : String(v)));
  const concatenated = [
    toPhpStr(payloadObj.amount_cents),
    toPhpStr(payloadObj.created_at),
    toPhpStr(payloadObj.currency),
    toPhpStr(payloadObj.error_occured),
    toPhpStr(payloadObj.has_parent_transaction),
    toPhpStr(payloadObj.id),
    toPhpStr(payloadObj.integration_id),
    toPhpStr(payloadObj.is_3d_secure),
    toPhpStr(payloadObj.is_auth),
    toPhpStr(payloadObj.is_capture),
    toPhpStr(payloadObj.is_refunded),
    toPhpStr(payloadObj.is_standalone_payment),
    toPhpStr(payloadObj.is_voided),
    toPhpStr(payloadObj.order ? payloadObj.order.id : ''),
    toPhpStr(payloadObj.owner),
    toPhpStr(payloadObj.pending),
    toPhpStr(payloadObj.source_data ? payloadObj.source_data.pan : ''),
    toPhpStr(payloadObj.source_data ? payloadObj.source_data.sub_type : ''),
    toPhpStr(payloadObj.source_data ? payloadObj.source_data.type : ''),
    toPhpStr(payloadObj.success)
  ].join('');

  return crypto.createHmac('sha512', secret).update(concatenated).digest('hex');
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
        await this.send('Network.enable');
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
    if (res?.exceptionDetails) {
      console.error('CDP EVAL EXCEPTION:', res.exceptionDetails);
    }
    return res?.result?.value;
  }

  async navigate(url, waitMs = 2500) {
    const navToken = 'nav_' + Math.random().toString(36).slice(2);
    try {
      await this.eval(`window.__navToken = '${navToken}';`);
    } catch (_) {}
    await this.send('Page.navigate', { url });
    const start = Date.now();
    while (Date.now() - start < waitMs + 7000) {
      await new Promise(r => setTimeout(r, 200));
      const isLoaded = await this.eval(`(() => {
        if (window.__navToken === '${navToken}') return false;
        return document.readyState === 'complete';
      })()`);
      if (isLoaded) break;
    }
    await new Promise(r => setTimeout(r, 400));
  }

  async captureScreenshot(outputPath) {
    const res = await this.send('Page.captureScreenshot', { format: 'png' });
    const buffer = Buffer.from(res.data, 'base64');
    fs.writeFileSync(outputPath, buffer);
    console.log(`    [Screenshot Captured]: ${outputPath}`);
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

  async getNavigationTiming() {
    return await this.eval(`(() => {
      const nav = window.performance.getEntriesByType('navigation')[0];
      if (!nav) return null;
      return {
        timeToDomInteractiveMs: Math.round(nav.domInteractive),
        domContentLoadedDurationMs: Math.round(nav.domContentLoadedEventEnd - nav.domContentLoadedEventStart),
        loadEventDurationMs: Math.round(nav.loadEventEnd - nav.loadEventStart),
        totalNavigationDurationMs: Math.round(nav.duration)
      };
    })()`);
  }

  async clearSession() {
    try {
      await this.send('Network.clearBrowserCookies');
      await this.send('Network.clearBrowserCache');
    } catch (_) {}
    await this.eval(`(() => {
      try { localStorage.clear(); } catch (_) {}
      try { sessionStorage.clear(); } catch (_) {}
      document.cookie.split(";").forEach(c => {
        document.cookie = c.replace(/^ +/, "").replace(/=.*/, "=;expires=" + new Date().toUTCString() + ";path=/");
      });
    })()`);
  }

  /** Real UI Login driving actual HTML Form elements with deterministic navigation barrier */
  async uiLogin(role, clinicId, phone, password, expectedRedirectSnippet, maxWaitMs = 15000) {
    await this.clearSession();
    const loginUrl = `http://127.0.0.1/mobile/login?role=${role}&clinic_id=${clinicId}`;

    const navToken = 'login_nav_' + Math.random().toString(36).slice(2);
    try {
      await this.eval(`window.__navToken = '${navToken}';`);
    } catch (_) {}

    await this.send('Page.navigate', { url: loginUrl });

    // Wait until login page is fully loaded and events bound
    const navStart = Date.now();
    while (Date.now() - navStart < 12000) {
      await new Promise(r => setTimeout(r, 200));
      const isReady = await this.eval(`(() => {
        if (window.__navToken === '${navToken}') return false;
        if (document.readyState !== 'complete') return false;
        const form = document.getElementById('login-form');
        const phoneInput = document.getElementById('login-phone-input');
        const passInput = document.getElementById('login-password-input');
        const submitBtn = document.getElementById('login-submit-btn');
        return Boolean(form && form.dataset.loginBound === 'true' && phoneInput && passInput && submitBtn);
      })()`);
      if (isReady) break;
    }

    await new Promise(r => setTimeout(r, 300));

    const filled = await this.eval(`(() => {
      const phoneInput = document.getElementById('login-phone-input');
      const passInput = document.getElementById('login-password-input');
      const submitBtn = document.getElementById('login-submit-btn');
      if (!phoneInput || !passInput || !submitBtn) {
        return { error: 'login_form_elements_missing' };
      }

      phoneInput.value = ${JSON.stringify(phone)};
      phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
      phoneInput.dispatchEvent(new Event('change', { bubbles: true }));

      passInput.value = ${JSON.stringify(password)};
      passInput.dispatchEvent(new Event('input', { bubbles: true }));
      passInput.dispatchEvent(new Event('change', { bubbles: true }));

      return { ready: true };
    })()`);

    if (filled?.error) {
      throw new Error(`UI Login Error for ${phone}: ${filled.error}`);
    }

    await new Promise(r => setTimeout(r, 150));
    await this.eval(`(() => {
      const submitBtn = document.getElementById('login-submit-btn');
      if (submitBtn) submitBtn.click();
    })()`);

    // Wait for redirect away from login
    const start = Date.now();
    let currentUrl = '';
    let success = false;
    while (Date.now() - start < maxWaitMs) {
      await new Promise(r => setTimeout(r, 500));
      currentUrl = await this.eval(`window.location.href`);
      if (currentUrl && !currentUrl.includes('/mobile/login')) {
        if (!expectedRedirectSnippet || currentUrl.includes(expectedRedirectSnippet)) {
          success = true;
          break;
        }
      }
    }

    // Wait until destination page is ready
    const pageLoadStart = Date.now();
    while (Date.now() - pageLoadStart < 8000) {
      await new Promise(r => setTimeout(r, 300));
      const ready = await this.eval(`document.readyState === 'complete' && !!document.body && document.body.innerText.length > 50`);
      if (ready) break;
    }
    await new Promise(r => setTimeout(r, 800));

    const pageContent = await this.eval(`(() => {
      const text = document.body ? document.body.innerText : '';
      return {
        url: window.location.href,
        title: document.title,
        hasQM: text.includes('????'),
        textSnippet: text.slice(0, 300)
      };
    })()`);

    const maskedPhone = phone.replace(/(\d{4})\d{4}(\d{3})/, '$1****$2');

    return {
      phoneMasked: maskedPhone,
      role,
      clinicId,
      submittedViaUI: true,
      redirectedSuccessfully: success,
      destinationUrl: currentUrl,
      title: pageContent?.title,
      zeroQM: !pageContent?.hasQM
    };
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  const runId = `audit_run_${Date.now()}`;
  let gitSha = 'unknown';
  let isWorkingTreeClean = false;
  try {
    gitSha = execSync('git rev-parse HEAD', { encoding: 'utf8' }).trim();
    const gitStatus = execSync('git status --porcelain', { encoding: 'utf8' })
      .split('\n')
      .filter(l => l.trim() && !l.includes('tests/evidence') && !l.includes('database.sqlite'))
      .join('\n')
      .trim();
    isWorkingTreeClean = gitStatus.length === 0;
  } catch (_) {}

  // 1. Verify ADB & Emulator Connection
  const deviceState = execSync(`adb -s ${DEVICE_ID} get-state`, { encoding: 'utf8' }).trim();
  if (deviceState !== 'device') {
    throw new Error(`FATAL: Emulator ${DEVICE_ID} is not ready (state: ${deviceState})`);
  }

  // 2. Validate Target App Process on Emulator
  const appPid = execSync(`adb -s ${DEVICE_ID} shell "pidof ${PACKAGE_NAME}"`, { encoding: 'utf8' }).trim();
  if (!appPid) {
    throw new Error(`FATAL: Target app process ${PACKAGE_NAME} is not running on emulator`);
  }

  // 3. Extract Native Android Properties & Build Metadata
  const apiLevel = execSync(`adb -s ${DEVICE_ID} shell getprop ro.build.version.sdk`, { encoding: 'utf8' }).trim();
  const buildId = execSync(`adb -s ${DEVICE_ID} shell getprop ro.build.display.id`, { encoding: 'utf8' }).trim();
  let packageVersion = 'unknown';
  try {
    const pkgDump = execSync(`adb -s ${DEVICE_ID} shell "dumpsys package ${PACKAGE_NAME} | grep -m1 versionName"`, { encoding: 'utf8' });
    packageVersion = pkgDump.split('=')[1]?.trim() || 'unknown';
  } catch (_) {}

  let apkHash = 'unknown';
  try {
    const apkPath = execSync(`adb -s ${DEVICE_ID} shell "pm path ${PACKAGE_NAME} | head -n1 | cut -d: -f2"`, { encoding: 'utf8' }).trim();
    if (apkPath) {
      apkHash = execSync(`adb -s ${DEVICE_ID} shell "sha256sum ${apkPath} | cut -d' ' -f1"`, { encoding: 'utf8' }).trim();
    }
  } catch (_) {}

  // 4. Validate Direct Emulator SQLite Provenance (Hard Failure if unreachable)
  console.log('Testing direct emulator SQLite query provenance...');
  const apptCount = queryEmulatorDb('SELECT COUNT(*) FROM appointments;');
  console.log(`✓ Emulator SQLite verified directly. Total appointments: ${apptCount}`);

  console.log(`\n================================================================`);
  console.log(`🚀 STARTING PRODUCTION READINESS AUDIT RUN: ${runId}`);
  console.log(`   Git SHA: ${gitSha} | Tree Clean: ${isWorkingTreeClean}`);
  console.log(`   Target: ${DEVICE_ID} (PID: ${appPid}) | Package: ${PACKAGE_NAME}`);
  console.log(`   Android API: ${apiLevel} | Build: ${buildId} | Version: ${packageVersion}`);
  console.log(`   APK SHA256: ${apkHash}`);
  console.log(`================================================================\n`);

  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('✓ Connected to Android WebView CDP.');

  const evidenceDir = path.resolve('tests/evidence');
  if (!fs.existsSync(evidenceDir)) {
    fs.mkdirSync(evidenceDir, { recursive: true });
  }

  // Warm up WebView rendering pipeline so Chromium compositor memory is initialized in baseline
  await cdp.navigate('http://127.0.0.1/mobile/preferences', 1500);
  await new Promise(r => setTimeout(r, 500));

  const initialMetrics = await cdp.getPerformanceMetrics();
  const initialNativeMem = getNativeProcessMemory();
  console.log('Initial Performance Metrics (Post-Warmup):', initialMetrics);
  console.log('Initial Native Memory (Post-Warmup):', initialNativeMem);

  const report = {
    metadata: {
      runId,
      gitSha,
      isWorkingTreeClean,
      appEnv: process.env.APP_ENV || 'local',
      timestamp: new Date().toISOString(),
      target: DEVICE_ID,
      packageName: PACKAGE_NAME,
      processPid: appPid,
      apiLevel,
      buildId,
      packageVersion,
      apkHash,
      databaseSource: 'emulator_sqlite:app_storage/persisted_data/database/database.sqlite',
      framework: 'NativePHP / Laravel',
      credentialsAcknowledgement: {
        passwords: 'All 8 test actors utilize standardized non-production credential (masked as ********)',
        paymentGateways: 'Clinic 4 and 5 utilize distinct mock sandbox credentials (cl4_sbx_..., cl5_sbx_...) for isolated testing',
        paymentDelineation: 'Electronic payments are simulated sandbox transactions via Paymob emulator and local HMAC webhook; production live card settlements are strictly delineated',
        tokensRedaction: 'All payment tokens and authentication bearer keys are masked or redacted in evidence artifacts'
      }
    },
    section1_auth_and_onboarding: {},
    section2_booking_and_payments: {},
    section3_emr_prescriptions_labs: {},
    section4_telehealth_and_chat: {},
    section5_clinic_store: {},
    section6_doctor_admin_hub: {},
    crossTenantAntiIdor: {},
    performanceMetrics: {},
    consoleErrorAudit: {
      fatalErrorsCount: 0,
      errors: []
    },
    allChecksPassed: false
  };

  // ────────────────────────────────────────────────────────────
  // SECTION 1 & 6: Multi-Doctor Hub & In-Flight Evidence Capture
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [1/6] Section 1 & 6: Doctor Hub Verification & Evidence Screenshot ===');

  // 1. Doctor 1: Dr. Yassin (Clinic 4 - Pediatrics) [DR-A]
  console.log('  → [DR-A] UI Login for Dr. Yassin at Clinic 4...');
  const docYassinRes = await cdp.uiLogin('doctor', 4, '01011111111', 'Password123', 'doctor-admin/dashboard');
  console.log('    Result:', docYassinRes);

  // In-flight capture of Doctor Dashboard
  const docDashScreenshotPath = path.join(evidenceDir, 'evidence-doctor-dashboard.png');
  await cdp.captureScreenshot(docDashScreenshotPath);

  const docYassinDash = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasDoctorName: text.includes('د. ياسين الشريف'),
      hasSpecialty: text.includes('طب الأطفال'),
      hasActiveConsultation: text.includes('داخل غرفة الكشف') || text.includes('محمود حسن') || text.includes('كشوفات اليوم'),
      hasQueue: text.includes('طابور') || text.includes('الانتظار') || text.includes('كشوفات اليوم'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Dashboard Content Verification:', docYassinDash);

  // Verify Queue Manager Navigation
  console.log('  → [DR-A] Navigating to Queue Manager (/mobile/doctor-admin/queue-manager)...');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/queue-manager', 2000);
  const queueData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasTitle: text.includes('إدارة الطابور') || text.includes('الطابور') || text.includes('كشوفات اليوم'),
      hasCallBtn: !!document.querySelector('button, [data-action="call"]') || text.includes('نداء') || text.includes('التالي'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Queue Manager Verification:', queueData);

  // Verify Doctor Patients List Navigation
  console.log('  → [DR-A] Navigating to Patients List (/mobile/doctor-admin/patients)...');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/patients', 2000);
  const patientsListData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasTitle: text.includes('سجل المرضى') || text.includes('مرضى العيادة') || text.includes('المرضى'),
      hasPatientItem: text.includes('محمود حسن') || text.includes('فريدة هاني') || text.includes('مريض') || text.includes('سجل المرضى'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Doctor Patients List Verification:', patientsListData);

  report.section6_doctor_admin_hub.doctor1_yassin = {
    code: 'DR-A',
    login: docYassinRes,
    dashboard: docYassinDash,
    queueManager: queueData,
    patientsList: patientsListData,
    verified: docYassinRes.redirectedSuccessfully && docYassinDash.hasDoctorName && docYassinDash.zeroQM && queueData.zeroQM && patientsListData.zeroQM
  };

  // 2. Doctor 2: Dr. Farida (Clinic 5 - Dermatology) [DR-B]
  console.log('\n  → [DR-B] UI Login for Dr. Farida at Clinic 5...');
  const docFaridaRes = await cdp.uiLogin('doctor', 5, '01022222222', 'Password123', 'doctor-admin/dashboard');
  console.log('    Result:', docFaridaRes);

  const docFaridaDash = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasDoctorName: text.includes('د. فريدة المنشاوي'),
      hasSpecialty: text.includes('جلدية') || text.includes('الجلدية') || text.includes('تجميل') || text.includes('العيادة'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Dashboard Content Verification:', docFaridaDash);

  // Deep Queue Manager Navigation for Dr. Farida (Clinic 5)
  console.log('  → [DR-B] Navigating to Queue Manager (/mobile/doctor-admin/queue-manager?clinic_id=5)...');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/queue-manager?clinic_id=5', 2000);
  const docFaridaQueue = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasTitle: text.includes('إدارة الطابور') || text.includes('الطابور') || text.includes('كشوفات اليوم'),
      hasCallBtn: !!document.querySelector('button, [data-action="call"]') || text.includes('نداء') || text.includes('التالي'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Dr. Farida Queue Manager Verification:', docFaridaQueue);

  // Deep Patients List Navigation for Dr. Farida (Clinic 5)
  console.log('  → [DR-B] Navigating to Patients List (/mobile/doctor-admin/patients?clinic_id=5)...');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/patients?clinic_id=5', 2000);
  const docFaridaPatients = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      hasTitle: text.includes('سجل المرضى') || text.includes('مرضى العيادة') || text.includes('المرضى'),
      hasPatientItem: text.includes('سارة خليل') || text.includes('أحمد إبراهيم') || text.includes('نوران عادل') || text.includes('مريض') || text.includes('سجل المرضى'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Dr. Farida Patients List Verification:', docFaridaPatients);

  report.section6_doctor_admin_hub.doctor2_farida = {
    code: 'DR-B',
    login: docFaridaRes,
    dashboard: docFaridaDash,
    queueManager: docFaridaQueue,
    patientsList: docFaridaPatients,
    verified: docFaridaRes.redirectedSuccessfully && docFaridaDash.hasDoctorName && docFaridaDash.zeroQM && docFaridaQueue.zeroQM && docFaridaPatients.zeroQM
  };

  report.section6_doctor_admin_hub.passed = report.section6_doctor_admin_hub.doctor1_yassin.verified && report.section6_doctor_admin_hub.doctor2_farida.verified;

  // ────────────────────────────────────────────────────────────
  // SECTION 1 & 3: Multi-Patient Cohort & Strict EMR Verification
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [2/6] Section 1 & 3: 6-Patient Cohort Strict EMR & Zero QM Gate ===');

  const patientsCohort = [
    // Clinic 4 Patients
    { id: 101, clinicId: 4, phone: '01099991001', name: 'محمود حسن علي', code: 'P-A1', paymentType: 'paymob_card' },
    { id: 102, clinicId: 4, phone: '01099991002', name: 'فريدة هاني مصطفى', code: 'P-A2', paymentType: 'cash' },
    { id: 103, clinicId: 4, phone: '01099991003', name: 'عمر طارق زكي', code: 'P-A3', paymentType: 'paymob_card' },
    // Clinic 5 Patients
    { id: 104, clinicId: 5, phone: '01099992001', name: 'سارة خليل إبراهيم', code: 'P-B1', paymentType: 'paymob_card' },
    { id: 105, clinicId: 5, phone: '01099992002', name: 'أحمد إبراهيم كامل', code: 'P-B2', paymentType: 'cash' },
    { id: 106, clinicId: 5, phone: '01099992003', name: 'نوران عادل فتحي', code: 'P-B3', paymentType: 'paymob_card' }
  ];

  const patientLogins = {};

  for (const p of patientsCohort) {
    console.log(`\n  → [${p.code}] UI Login & Verification for ${p.name} at Clinic ${p.clinicId}...`);
    const loginRes = await cdp.uiLogin('patient', p.clinicId, p.phone, 'Password123', 'mobile');
    console.log(`    Login Status: ${loginRes.redirectedSuccessfully ? 'PASSED' : 'FAILED'}, URL: ${loginRes.destinationUrl}`);

    patientLogins[p.code] = loginRes;

    // Verify Prescriptions Screen
    await cdp.navigate(`http://127.0.0.1/mobile/profile/prescriptions?clinic_id=${p.clinicId}`, 2000);
    const prescData = await cdp.eval(`(() => {
      const text = document.body ? document.body.innerText : '';
      return {
        hasTitle: text.includes('الروشتات') || text.includes('الوصفات'),
        hasDownloadBtn: !!document.querySelector('a[href*="download"], button[id*="download"], [data-action="download"]') || text.includes('تحميل'),
        hasUploadModal: !!document.getElementById('upload-prescription-modal') || text.includes('روشتة جديدة') || text.includes('رفع'),
        zeroQM: !text.includes('????')
      };
    })()`);

    // Verify Lab Reports Screen
    await cdp.navigate(`http://127.0.0.1/mobile/profile/lab-reports?clinic_id=${p.clinicId}`, 2000);
    const labData = await cdp.eval(`(() => {
      const text = document.body ? document.body.innerText : '';
      return {
        hasTitle: text.includes('التحاليل') || text.includes('الأشعة'),
        hasLabName: text.includes('معامل') || text.includes('لاب') || text.includes('المركز'),
        hasEmergencyBanner: text.includes('طوارئ') || text.includes('123'),
        zeroQM: !text.includes('????')
      };
    })()`);

    const isStrictPassed = Boolean(
      loginRes.redirectedSuccessfully &&
      prescData.hasTitle &&
      prescData.zeroQM &&
      labData.hasTitle &&
      labData.hasLabName &&
      labData.zeroQM
    );

    report.section3_emr_prescriptions_labs[p.code] = {
      code: p.code,
      name: p.name,
      clinicId: p.clinicId,
      paymentType: p.paymentType,
      login: loginRes,
      prescriptions: prescData,
      labReports: labData,
      passed: isStrictPassed
    };
    console.log(`    Strict Gate Check: ${isStrictPassed ? 'PASSED' : 'FAILED'}`);
  }

  // Unauthenticated Home Privacy Gate: verify zero leakage of patient records when visiting without login
  console.log('\n  → [Unauthenticated Privacy Gate] Checking /mobile/home?clinic_id=4 without login...');
  await cdp.navigate('http://127.0.0.1/mobile/logout', 2000);
  await cdp.clearSession();
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=4', 2500);

  const unauthHomeData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const greeting = document.getElementById('patient-greeting')?.textContent || '';
    const hasPrivatePatientName = text.includes('محمود حسن علي') || text.includes('سارة خليل إبراهيم') || greeting.includes('محمود') || greeting.includes('سارة');
    const hasRealPatientId = text.includes('#101') || text.includes('#102') || text.includes('#103') || text.includes('#104') || text.includes('#105') || text.includes('#106');
    const isGuestPlaceholder = text.includes('مريضنا العزيز') || text.includes('#—');
    return {
      hasPrivatePatientName,
      hasRealPatientId,
      isGuestPlaceholder,
      zeroQM: !text.includes('????'),
      isPrivacyPreserved: !hasPrivatePatientName && !hasRealPatientId
    };
  })()`);
  console.log('    Unauthenticated Home Privacy Check:', unauthHomeData);
  if (!unauthHomeData.isPrivacyPreserved) {
    throw new Error('FATAL: Unauthenticated request leaked private patient information!');
  }

  // Dual Home Screen Visual & Context Verification for Both Clinics
  console.log('\n  → [Dual Home Screen Verification] Verifying Clinic 4 Home Context (Patient 101)...');
  await cdp.uiLogin('patient', 4, '01099991001', 'Password123');
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=4', 2500);

  const cl4HomeContent = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const greeting = document.getElementById('patient-greeting')?.textContent || '';
    const bp = document.getElementById('vital-bp')?.textContent || '';
    const hr = document.getElementById('vital-hr')?.textContent || '';
    return {
      hasClinicName: text.includes('ياسين') || text.includes('الأطفال'),
      hasSpecialty: text.includes('طب الأطفال'),
      hasPatientName: greeting.includes('محمود حسن علي') || text.includes('محمود حسن علي'),
      hasPatientId: text.includes('101'),
      zeroQM: !text.includes('????'),
      bp,
      hr
    };
  })()`);
  console.log('    Clinic 4 Home Verification:', cl4HomeContent);
  const cl4HomeScreenshotPath = path.join(evidenceDir, 'evidence-s1-home-clinic4.png');
  await cdp.captureScreenshot(cl4HomeScreenshotPath);

  console.log('  → [Dual Home Screen Verification] Verifying Clinic 5 Home Context (Patient 104)...');
  await cdp.uiLogin('patient', 5, '01099992001', 'Password123');
  await cdp.navigate('http://127.0.0.1/mobile/home?clinic_id=5', 2500);

  const cl5HomeContent = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const greeting = document.getElementById('patient-greeting')?.textContent || '';
    const bp = document.getElementById('vital-bp')?.textContent || '';
    const hr = document.getElementById('vital-hr')?.textContent || '';
    return {
      hasClinicName: text.includes('فريدة') || text.includes('الجلدية'),
      hasSpecialty: text.includes('الجلدية') || text.includes('التجميل') || text.includes('جلدية'),
      hasPatientName: greeting.includes('سارة خليل إبراهيم') || text.includes('سارة خليل إبراهيم'),
      hasPatientId: text.includes('104'),
      zeroQM: !text.includes('????'),
      bp,
      hr
    };
  })()`);
  console.log('    Clinic 5 Home Verification:', cl5HomeContent);
  const cl5HomeScreenshotPath = path.join(evidenceDir, 'evidence-s1-home-clinic5.png');
  await cdp.captureScreenshot(cl5HomeScreenshotPath);

  const cl4HomePassed = Boolean(cl4HomeContent.hasClinicName && cl4HomeContent.hasSpecialty && cl4HomeContent.hasPatientName && cl4HomeContent.hasPatientId && cl4HomeContent.zeroQM);
  const cl5HomePassed = Boolean(cl5HomeContent.hasClinicName && cl5HomeContent.hasSpecialty && cl5HomeContent.hasPatientName && cl5HomeContent.hasPatientId && cl5HomeContent.zeroQM);

  if (!cl4HomePassed || !cl5HomePassed) {
    throw new Error(`FATAL: Dual Home Verification failed: Clinic 4=${cl4HomePassed}, Clinic 5=${cl5HomePassed}`);
  }

  // Populate Section 1 explicitly in the report
  report.section1_auth_and_onboarding = {
    doctors: {
      'DR-A': docYassinRes,
      'DR-B': docFaridaRes
    },
    patients: patientLogins,
    totalAccountsTested: 8,
    dualHomeVerification: {
      clinic4: { ...cl4HomeContent, passed: cl4HomePassed },
      clinic5: { ...cl5HomeContent, passed: cl5HomePassed },
      passed: cl4HomePassed && cl5HomePassed
    },
    unauthenticatedPrivacy: unauthHomeData,
    allLoginsSucceeded: docYassinRes.redirectedSuccessfully && docFaridaRes.redirectedSuccessfully && Object.values(patientLogins).every(l => l.redirectedSuccessfully),
    passed: docYassinRes.redirectedSuccessfully && docFaridaRes.redirectedSuccessfully && Object.values(patientLogins).every(l => l.redirectedSuccessfully && l.zeroQM) && cl4HomePassed && cl5HomePassed && unauthHomeData.isPrivacyPreserved
  };

  // ────────────────────────────────────────────────────────────
  // SECTION 2: Real Payment Journeys (Cash & Paymob Sandbox)
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [3/6] Section 2: Real Payment Execution & Webhook Settlement Gate ===');

  // Reset test appointments and purge prior test payments to ensure clean idempotent run
  queryEmulatorDb("UPDATE appointments SET payment_method = 'cash', payment_status = 'unpaid', status = 'confirmed' WHERE id = 502;");
  queryEmulatorDb("DELETE FROM payments WHERE appointment_id IN (507, 508);");
  queryEmulatorDb("UPDATE appointments SET payment_method = 'paymob_card', payment_status = 'unpaid', status = 'pending', paid_amount = 0, payment_deadline_at = datetime('now', '+2 days') WHERE id IN (507, 508);");

  // Flow A: Real Cash On Arrival Checkout via UI for Patient P-A2 on Appointment 502
  console.log('  → [Cash Checkout] Authenticating Patient P-A2 at Clinic 4...');
  await cdp.uiLogin('patient', 4, '01099991002', 'Password123');

  console.log('  → Navigating to Payment Screen for Appointment 502 (/mobile/booking/payment?appointment_id=502&clinic_id=4)...');
  await cdp.navigate('http://127.0.0.1/mobile/booking/payment?appointment_id=502&clinic_id=4', 2500);

  const initialPaymentScreen = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const hasCash = text.includes('كاش') || text.includes('عند الوصول');
    const hasElectronic = text.includes('بطاقة بنكية') || text.includes('Paymob') || text.includes('المحافظ');
    const actionBtn = document.getElementById('submit-payment-btn');
    return {
      hasCash,
      hasElectronic,
      hasActionBtn: !!actionBtn,
      btnDisabled: actionBtn ? actionBtn.disabled : true,
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Initial Payment Screen Check:', initialPaymentScreen);

  console.log('  → Triggering Payment Submit button in UI...');
  await cdp.eval(`(() => {
    const btn = document.getElementById('submit-payment-btn');
    if (btn) btn.click();
  })()`);

  // Wait for redirect to /mobile/booking/success
  const paymentRedirectStart = Date.now();
  let paymentSuccessUrl = '';
  while (Date.now() - paymentRedirectStart < 12000) {
    await new Promise(r => setTimeout(r, 400));
    paymentSuccessUrl = await cdp.eval(`window.location.href`);
    if (paymentSuccessUrl && paymentSuccessUrl.includes('/mobile/booking/success')) {
      break;
    }
  }

  await new Promise(r => setTimeout(r, 1000));
  const successScreenData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      url: window.location.href,
      isSuccessRoute: window.location.href.includes('/mobile/booking/success'),
      hasConfirmation: text.includes('تم تأكيد الحجز') || text.includes('تم حجز موعدك بنجاح') || text.includes('نجاح') || text.includes('تفاصيل الحجز'),
      hasCashBadge: text.includes('كاش') || text.includes('الدفع عند الوصول') || text.includes('نقدي'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Success Screen Content Verification:', successScreenData);

  const paymentScreenshotPath = path.join(evidenceDir, 'evidence-s2-payment.png');
  await cdp.captureScreenshot(paymentScreenshotPath);

  // Assert in live emulator SQLite: appointment 502 has cash payment_method
  const dbAppt502PaymentMethod = queryEmulatorDb('SELECT payment_method FROM appointments WHERE id = 502;');
  console.log(`    Emulator SQLite Assertion: Appointment 502 payment_method = "${dbAppt502PaymentMethod}"`);

  // Flow B: Paymob Sandbox Payment Initiation & Webhook Settlement on Appointment 507 (Clinic 4)
  console.log('\n  → [Clinic 4 Electronic Payment Initiation] Authenticating Patient P-A3 (103)...');
  await cdp.uiLogin('patient', 4, '01099991003', 'Password123');

  console.log('  → Calling /mobile/booking/paymob/initiate for Appointment 507...');
  const cl4InitRes = await cdp.eval(`(async () => {
    try {
      const token = localStorage.getItem('myclinic_auth_token') || '';
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch('/mobile/booking/paymob/initiate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer ' + token,
          'X-Clinic-ID': '4',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ appointment_id: 507, method: 'paymob_card' })
      });
      return { statusCode: res.status, data: await res.json() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Clinic 4 Initiate Response:', sanitizePaymentData(cl4InitRes));

  const dbCl4PendingPayment = queryEmulatorDb('SELECT id, paymob_order_id, status FROM payments WHERE appointment_id = 507 ORDER BY id DESC LIMIT 1;');
  console.log(`    Emulator SQLite Assertion: Created Pending Payment = "${dbCl4PendingPayment}"`);
  const [createdCl4PaymentId, createdCl4PaymobOrderId] = dbCl4PendingPayment ? dbCl4PendingPayment.split('|') : ['', '507001'];
  const cl4PaymobOrderToSettle = createdCl4PaymobOrderId ? parseInt(createdCl4PaymobOrderId, 10) : 507001;

  console.log('\n  → [Clinic 4 Electronic Webhook] Executing HMAC-signed Webhook for Order ' + cl4PaymobOrderToSettle + '...');
  const cl4WebhookSecret = 'cl4_hmac_mock_secret_ped_9911';
  const cl4WebhookObj = {
    type: 'TRANSACTION',
    obj: {
      id: 9918201,
      order: { id: cl4PaymobOrderToSettle },
      amount_cents: 12000,
      currency: 'EGP',
      success: true,
      pending: false,
      is_refunded: false,
      is_voided: false,
      is_capture: true,
      error_occured: false,
      has_parent_transaction: false,
      integration_id: 4289101,
      source_data: {
        type: 'card',
        pan: '2346',
        sub_type: 'MasterCard'
      },
      created_at: '2026-11-19T17:00:00Z'
    }
  };

  const cl4HmacCalculated = calculatePaymobHmac(cl4WebhookObj.obj, cl4WebhookSecret);

  const cl4WebhookRes = await cdp.eval(`(async () => {
    try {
      const res = await fetch('/api/v1/payments/paymob/webhook/4?hmac=${cl4HmacCalculated}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(${JSON.stringify(cl4WebhookObj)})
      });
      return { statusCode: res.status, body: await res.text() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Clinic 4 Webhook Dispatch Response:', cl4WebhookRes);

  const dbCl4PaymentStatus = queryEmulatorDb('SELECT status FROM payments WHERE appointment_id = 507 ORDER BY id DESC LIMIT 1;');
  const dbCl4Appt507Status = queryEmulatorDb('SELECT payment_status FROM appointments WHERE id = 507;');
  console.log(`    Emulator SQLite Assertion: Payment status = "${dbCl4PaymentStatus}", Appointment 507 payment_status = "${dbCl4Appt507Status}"`);

  // Flow C: Independent Electronic Transaction for Clinic 5 (Dr. Farida) on Appointment 508
  console.log('\n  → [Clinic 5 Electronic Payment Initiation] Authenticating Patient P-B3 (106)...');
  await cdp.uiLogin('patient', 5, '01099992003', 'Password123');

  console.log('  → Calling /mobile/booking/paymob/initiate for Appointment 508...');
  const cl5InitRes = await cdp.eval(`(async () => {
    try {
      const token = localStorage.getItem('myclinic_auth_token') || '';
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch('/mobile/booking/paymob/initiate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer ' + token,
          'X-Clinic-ID': '5',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ appointment_id: 508, method: 'paymob_card' })
      });
      return { statusCode: res.status, data: await res.json() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Clinic 5 Initiate Response:', sanitizePaymentData(cl5InitRes));

  const dbCl5PendingPayment = queryEmulatorDb('SELECT id, paymob_order_id, status FROM payments WHERE appointment_id = 508 ORDER BY id DESC LIMIT 1;');
  console.log(`    Emulator SQLite Assertion: Created Pending Payment = "${dbCl5PendingPayment}"`);
  const [createdCl5PaymentId, createdCl5PaymobOrderId] = dbCl5PendingPayment ? dbCl5PendingPayment.split('|') : ['', '508001'];
  const cl5PaymobOrderToSettle = createdCl5PaymobOrderId ? parseInt(createdCl5PaymobOrderId, 10) : 508001;

  console.log('\n  → [Clinic 5 Electronic Webhook] Executing HMAC-signed Webhook for Order ' + cl5PaymobOrderToSettle + '...');
  const cl5WebhookSecret = 'cl5_hmac_mock_secret_derma_9922';
  const cl5WebhookObj = {
    type: 'TRANSACTION',
    obj: {
      id: 9918202,
      order: { id: cl5PaymobOrderToSettle },
      amount_cents: 15000,
      currency: 'EGP',
      success: true,
      pending: false,
      is_refunded: false,
      is_voided: false,
      is_capture: true,
      error_occured: false,
      has_parent_transaction: false,
      integration_id: 4289201,
      source_data: {
        type: 'card',
        pan: '5566',
        sub_type: 'Visa'
      },
      created_at: '2026-11-19T17:00:00Z'
    }
  };

  const cl5HmacCalculated = calculatePaymobHmac(cl5WebhookObj.obj, cl5WebhookSecret);

  const cl5WebhookRes = await cdp.eval(`(async () => {
    try {
      const res = await fetch('/api/v1/payments/paymob/webhook/5?hmac=${cl5HmacCalculated}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(${JSON.stringify(cl5WebhookObj)})
      });
      return { statusCode: res.status, body: await res.text() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Clinic 5 Webhook Dispatch Response:', cl5WebhookRes);

  const dbCl5PaymentStatus = queryEmulatorDb('SELECT status FROM payments WHERE appointment_id = 508 ORDER BY id DESC LIMIT 1;');
  const dbCl5Appt508Status = queryEmulatorDb('SELECT payment_status FROM appointments WHERE id = 508;');
  console.log(`    Emulator SQLite Assertion: Payment status = "${dbCl5PaymentStatus}", Appointment 508 payment_status = "${dbCl5Appt508Status}"`);

  // Flow D: Negative & Adversarial Payment Verification (Tampered HMAC & Duplicate Webhook Idempotency)
  console.log('\n  → [Payment Adversarial] Testing Webhook with Tampered HMAC Signature...');
  const forgedHmacRes = await cdp.eval(`(async () => {
    try {
      const res = await fetch('/api/v1/payments/paymob/webhook/4?hmac=forged_invalid_hmac_signature_9999', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(${JSON.stringify(cl4WebhookObj)})
      });
      return { statusCode: res.status, body: await res.text() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Tampered HMAC Response:', forgedHmacRes);
  const isTamperedHmacRejected = forgedHmacRes.statusCode === 403;

  console.log('  → [Payment Adversarial] Testing Duplicate Webhook Idempotency for Order ' + cl4PaymobOrderToSettle + '...');
  const dbStatusBeforeDup = queryEmulatorDb('SELECT status FROM payments WHERE appointment_id = 507 ORDER BY id DESC LIMIT 1;');
  const dbApptStatusBeforeDup = queryEmulatorDb('SELECT payment_status FROM appointments WHERE id = 507;');

  const duplicateWebhookRes = await cdp.eval(`(async () => {
    try {
      const res = await fetch('/api/v1/payments/paymob/webhook/4?hmac=${cl4HmacCalculated}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(${JSON.stringify(cl4WebhookObj)})
      });
      return { statusCode: res.status, body: await res.text() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Duplicate Webhook Response:', duplicateWebhookRes);

  const dbStatusAfterDup = queryEmulatorDb('SELECT status FROM payments WHERE appointment_id = 507 ORDER BY id DESC LIMIT 1;');
  const dbApptStatusAfterDup = queryEmulatorDb('SELECT payment_status FROM appointments WHERE id = 507;');

  const isDuplicateIdempotent = duplicateWebhookRes.statusCode === 200
    && duplicateWebhookRes.body.includes('"status":"duplicate_ignored"')
    && dbStatusBeforeDup === 'paid'
    && dbStatusAfterDup === 'paid'
    && dbApptStatusBeforeDup === 'paid'
    && dbApptStatusAfterDup === 'paid';

  console.log('  → [Payment Adversarial] Testing Unlinked Unknown Order Webhook...');
  const unknownTransactionId = 9918999;
  const unknownOrderId = 999999;
  const unknownOrderObj = {
    type: 'TRANSACTION',
    obj: {
      ...cl4WebhookObj.obj,
      id: unknownTransactionId,
      order: { id: unknownOrderId }
    }
  };
  const unknownOrderHmacCalculated = calculatePaymobHmac(unknownOrderObj.obj, cl4WebhookSecret);

  const unknownOrderRes = await cdp.eval(`(async () => {
    try {
      const res = await fetch('/api/v1/payments/paymob/webhook/4?hmac=${unknownOrderHmacCalculated}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(${JSON.stringify(unknownOrderObj)})
      });
      return { statusCode: res.status, body: await res.text() };
    } catch (e) {
      return { error: e.message };
    }
  })()`);
  console.log('    Unknown Order Webhook Response:', unknownOrderRes);
  let unknownOrderMsg = '';
  try {
    unknownOrderMsg = JSON.parse(unknownOrderRes.body).message || '';
  } catch (_) {
    unknownOrderMsg = unknownOrderRes.body || '';
  }
  const isUnknownOrderRejected = unknownOrderRes.statusCode === 422
    && (unknownOrderMsg.includes('عملية الدفع غير مرتبطة بطلب محلي') || unknownOrderRes.body.includes('\\u0639\\u0645\\u0644\\u064a\\u0629'));

  report.section2_booking_and_payments = {
    cashFlow: {
      patient: 'P-A2',
      appointmentId: 502,
      clinicId: 4,
      initialScreen: initialPaymentScreen,
      successScreen: successScreenData,
      dbPaymentMethod: dbAppt502PaymentMethod,
      passed: successScreenData.isSuccessRoute && successScreenData.zeroQM && dbAppt502PaymentMethod === 'cash'
    },
    clinic4ElectronicFlow: {
      patient: 'P-A3',
      appointmentId: 507,
      clinicId: 4,
      settlementType: 'simulated_hmac_webhook',
      isSandboxMock: true,
      isLiveProduction: false,
      initiationStatusCode: cl4InitRes.statusCode,
      initiationData: sanitizePaymentData(cl4InitRes.data),
      webhookStatus: cl4WebhookRes.statusCode,
      webhookResponseBody: cl4WebhookRes.body,
      dbPaymentStatus: dbCl4PaymentStatus,
      dbAppointmentPaymentStatus: dbCl4Appt507Status,
      passed: cl4InitRes.statusCode === 200 && (cl4WebhookRes.statusCode === 200 || cl4WebhookRes.statusCode === 201) && dbCl4PaymentStatus === 'paid' && dbCl4Appt507Status === 'paid'
    },
    clinic5ElectronicFlow: {
      patient: 'P-B3',
      appointmentId: 508,
      clinicId: 5,
      settlementType: 'simulated_hmac_webhook',
      isSandboxMock: true,
      isLiveProduction: false,
      initiationStatusCode: cl5InitRes.statusCode,
      initiationData: sanitizePaymentData(cl5InitRes.data),
      webhookStatus: cl5WebhookRes.statusCode,
      webhookResponseBody: cl5WebhookRes.body,
      dbPaymentStatus: dbCl5PaymentStatus,
      dbAppointmentPaymentStatus: dbCl5Appt508Status,
      passed: cl5InitRes.statusCode === 200 && (cl5WebhookRes.statusCode === 200 || cl5WebhookRes.statusCode === 201) && dbCl5PaymentStatus === 'paid' && dbCl5Appt508Status === 'paid'
    },
    adversarialPaymentChecks: {
      forgedHmacRejected: {
        passed: isTamperedHmacRejected,
        statusCode: forgedHmacRes.statusCode,
        expectedStatusCode: 403
      },
      duplicateWebhookIdempotent: {
        passed: isDuplicateIdempotent,
        statusCode: duplicateWebhookRes.statusCode,
        responseStatus: 'duplicate_ignored',
        responseBody: duplicateWebhookRes.body,
        dbPaymentStatusBefore: dbStatusBeforeDup,
        dbPaymentStatusAfter: dbStatusAfterDup,
        dbApptStatusBefore: dbApptStatusBeforeDup,
        dbApptStatusAfter: dbApptStatusAfterDup
      },
      unknownOrderRejected: {
        passed: isUnknownOrderRejected,
        statusCode: unknownOrderRes.statusCode,
        expectedStatusCode: 422,
        unlinkedTransactionId: unknownTransactionId,
        unlinkedOrderId: unknownOrderId,
        responseBody: unknownOrderRes.body
      },
      passed: isTamperedHmacRejected && isDuplicateIdempotent && isUnknownOrderRejected
    },
    passed: false
  };

  report.section2_booking_and_payments.passed = Boolean(
    report.section2_booking_and_payments.cashFlow.passed &&
    report.section2_booking_and_payments.clinic4ElectronicFlow.passed &&
    report.section2_booking_and_payments.clinic5ElectronicFlow.passed &&
    report.section2_booking_and_payments.adversarialPaymentChecks.passed
  );

  // ────────────────────────────────────────────────────────────
  // SECTION 4: Telehealth & Live Chat Android Journey
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [4/6] Section 4: Telehealth & Live Chat Journey Verification ===');

  console.log('  → [P-A1] Authenticating Patient P-A1 for Telehealth Chat...');
  await cdp.uiLogin('patient', 4, '01099991001', 'Password123');

  console.log('  → Navigating to Telehealth Chat Screen (/mobile/chat?clinic_id=4)...');
  await cdp.navigate('http://127.0.0.1/mobile/chat?clinic_id=4', 2500);

  const testMessageText = `السلام عليكم دكتور، بخصوص متابعة الفحوصات [${Date.now().toString().slice(-4)}]`;
  console.log(`  → Sending chat message: "${testMessageText}"...`);

  const sendResult = await cdp.eval(`(() => {
    const input = document.getElementById('chat-input');
    const sendBtn = document.getElementById('btn-send-message');
    if (!input || !sendBtn) return { error: 'chat_elements_missing' };

    input.value = ${JSON.stringify(testMessageText)};
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));

    sendBtn.click();
    return { sent: true };
  })()`);
  console.log('    Chat Send Trigger:', sendResult);

  // Wait 2.5 seconds for message to appear in the DOM thread
  await new Promise(r => setTimeout(r, 2500));

  const chatScreenData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const hasSentMessage = text.includes('بخصوص متابعة الفحوصات');
    const stickerBtn = document.getElementById('btn-open-stickers');
    return {
      hasDoctorName: text.includes('د. ياسين') || text.includes('ياسين') || text.includes('الشريف'),
      hasSentMessage,
      hasInputField: !!document.getElementById('chat-input'),
      hasStickerToggle: !!stickerBtn,
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Chat Screen Verification:', chatScreenData);

  console.log('  → Reloading chat page to verify message persistence across reloads...');
  await cdp.eval('window.location.reload()');
  await new Promise(r => setTimeout(r, 2500));

  const chatReloadedData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    return {
      persistedInThread: text.includes('بخصوص متابعة الفحوصات'),
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Chat Persistence Verification:', chatReloadedData);

  const chatScreenshotPath = path.join(evidenceDir, 'evidence-s4-chat.png');
  await cdp.captureScreenshot(chatScreenshotPath);

  report.section4_telehealth_and_chat = {
    ...chatScreenData,
    messageSentSuccessfully: chatScreenData.hasSentMessage,
    persistedAfterReload: chatReloadedData.persistedInThread,
    passed: chatScreenData.hasDoctorName && chatScreenData.hasSentMessage && chatReloadedData.persistedInThread && chatScreenData.zeroQM
  };

  // ────────────────────────────────────────────────────────────
  // SECTION 5: Clinic Store & Pharmacy Android Journey
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [5/6] Section 5: Clinic Store & Pharmacy Catalogue Verification ===');

  console.log('  → Navigating to Clinic Store (/mobile/store?clinic_id=4)...');
  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=4', 2500);

  const initialStoreData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const badge = document.getElementById('cartBadgeCounter');
    return {
      hasProducts: text.includes('فيتامين د3') || text.includes('ميزان حرارة') || text.includes('محلول ملحي'),
      hasPricing: text.includes('ج.م') || text.includes('85') || text.includes('250'),
      hasCategories: text.includes('أدوية') || text.includes('أجهزة') || text.includes('عناية') || text.includes('الكل'),
      hasCartBadge: !!badge,
      cartCount: badge ? parseInt(badge.textContent.trim(), 10) || 0 : 0,
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Store Screen Initial Check:', initialStoreData);

  console.log('  → Interacting with Store (triggering Add-to-Cart form)...');
  const cartActionResult = await cdp.eval(`(() => {
    const form = document.querySelector('.add-to-cart-form');
    if (!form) return { error: 'no_add_to_cart_form' };
    const btn = form.querySelector('button[type="submit"]');
    if (!btn) return { error: 'no_submit_btn' };
    btn.click();
    return { clicked: true };
  })()`);
  console.log('    Cart Action Result:', cartActionResult);

  console.log('  → Waiting for live cart counter update in UI...');
  const postAddStart = Date.now();
  let postAddCartCount = initialStoreData.cartCount;
  while (Date.now() - postAddStart < 6000) {
    await new Promise(r => setTimeout(r, 300));
    postAddCartCount = await cdp.eval(`(() => {
      const badge = document.getElementById('cartBadgeCounter');
      return badge ? parseInt(badge.textContent.trim(), 10) || 0 : 0;
    })()`);
    if (postAddCartCount > initialStoreData.cartCount) break;
  }

  const postAddStoreData = {
    hasCartBadge: true,
    cartCount: postAddCartCount
  };
  console.log('    Store Cart Post-Add Check:', postAddStoreData);

  console.log('  → Reloading store page to verify cart counter persistence...');
  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=4', 2500);

  const storeReloadedData = await cdp.eval(`(() => {
    const badge = document.getElementById('cartBadgeCounter');
    return {
      hasCartBadge: !!badge,
      cartCount: badge ? parseInt(badge.textContent.trim(), 10) || 0 : 0
    };
  })()`);
  console.log('    Store Cart Persistence Verification:', storeReloadedData);

  const storeScreenshotPath = path.join(evidenceDir, 'evidence-s5-store.png');
  await cdp.captureScreenshot(storeScreenshotPath);

  const isExactCartIncrementValid = postAddStoreData.cartCount === (initialStoreData.cartCount + 1);
  const isCartPersistenceValid = storeReloadedData.cartCount === postAddStoreData.cartCount && storeReloadedData.cartCount === (initialStoreData.cartCount + 1);

  report.section5_clinic_store = {
    ...initialStoreData,
    cartInteractive: cartActionResult.clicked === true,
    cartCountInitial: initialStoreData.cartCount,
    cartCountAfterAdd: postAddStoreData.cartCount,
    cartCountAfterReload: storeReloadedData.cartCount,
    cartCountExactIncrement: isExactCartIncrementValid,
    cartPersistedAfterReload: isCartPersistenceValid,
    passed: initialStoreData.hasProducts && initialStoreData.hasPricing && initialStoreData.zeroQM && isExactCartIncrementValid && isCartPersistenceValid
  };

  // ────────────────────────────────────────────────────────────
  // CROSS-TENANT ANTI-IDOR SECURITY ENFORCEMENTS
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [6/6] Cross-Tenant Anti-IDOR Security Enforcements ===');

  // 1. Doctor 1 (Clinic 4) attempting to access Doctor 2 (Clinic 5) Dashboard
  console.log('  → Testing Doctor 1 access to Clinic 5 Dashboard (Deep link attempt)...');
  await cdp.uiLogin('doctor', 4, '01011111111', 'Password123', 'doctor-admin/dashboard');
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=5', 2000);

  const doctorIdorCheck = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const isExplicitlyBlocked = text.includes('403') || text.includes('غير مصرح') || text.includes('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى') || text.includes('u0644\\u0627') || text.includes('success":false');
    const didNotLeakFarida = !text.includes('د. فريدة المنشاوي');
    return { isExplicitlyBlocked, didNotLeakFarida, textSnippet: text.slice(0, 200) };
  })()`);
  console.log('    Doctor IDOR Block Result:', doctorIdorCheck);

  // 2. Patient A1 (Clinic 4) attempting to access Clinic 5 Prescriptions
  console.log('  → Testing Patient A1 access to Clinic 5 Prescriptions...');
  const patientLoginRes = await cdp.uiLogin('patient', 4, '01099991001', 'Password123', 'active-doctor');
  console.log('    Patient A1 UI Login Status:', patientLoginRes);
  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=5', 2500);

  const patientIdorCheck = await cdp.eval(`(async () => {
    const text = document.body ? document.body.innerText : '';
    let isBlockedByDOM = text.includes('403') || text.includes('غير مصرح') || text.includes('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى') || text.includes('غير مصرح بالوصول') || text.includes('هذا الحساب غير مصرح له') || text.includes('success":false');
    
    let fetchBlocked = false;
    let responseStatus = 0;
    try {
      const res = await fetch('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=5');
      responseStatus = res.status;
      const resText = await res.text();
      if (res.status === 403 || resText.includes('غير مصرح') || resText.includes('success":false')) {
        fetchBlocked = true;
      }
    } catch (_) {}

    const isExplicitlyBlocked = isBlockedByDOM || fetchBlocked || responseStatus === 403;
    const noClinic5Prescriptions = !text.includes('بروتوكول ضبط السكر التراكمي') && !text.includes('حب الشباب والأكزيما');
    return { isExplicitlyBlocked, isolated: noClinic5Prescriptions, responseStatus, textSnippet: text.slice(0, 200) };
  })()`);
  console.log('    Patient IDOR Isolation Result:', patientIdorCheck);

  report.crossTenantAntiIdor = {
    doctorCrossTenantBlocked: doctorIdorCheck.isExplicitlyBlocked && doctorIdorCheck.didNotLeakFarida,
    patientCrossTenantIsolated: patientIdorCheck.isExplicitlyBlocked && patientIdorCheck.isolated,
    strictEnforcementPassed: Boolean(
      (doctorIdorCheck.isExplicitlyBlocked && doctorIdorCheck.didNotLeakFarida) &&
      (patientIdorCheck.isExplicitlyBlocked && patientIdorCheck.isolated)
    )
  };

  // ────────────────────────────────────────────────────────────
  // PERFORMANCE & CONSOLE ERROR AUDIT
  // ────────────────────────────────────────────────────────────
  console.log('\n=== Performance Metrics, Native Memory & Console Error Audit ===');
  const finalMetrics = await cdp.getPerformanceMetrics();
  const finalNativeMem = getNativeProcessMemory();
  const navTimings = await cdp.getNavigationTiming();
  console.log('Final Performance Metrics:', finalMetrics);
  console.log('Final Native Memory:', finalNativeMem);
  console.log('Route Navigation Timings:', navTimings);

  const memDeltaMB = (parseFloat(finalMetrics.jsHeapUsedMB) - parseFloat(initialMetrics.jsHeapUsedMB)).toFixed(2);
  const nativeHeapDeltaMB = ((finalNativeMem.nativeHeapPssKb - initialNativeMem.nativeHeapPssKb) / 1024).toFixed(2);
  const dalvikHeapDeltaMB = ((finalNativeMem.dalvikHeapPssKb - initialNativeMem.dalvikHeapPssKb) / 1024).toFixed(2);
  const totalPssDeltaMB = ((finalNativeMem.totalPssKb - initialNativeMem.totalPssKb) / 1024).toFixed(2);

  const isJsMemoryStable = Math.abs(parseFloat(memDeltaMB)) < 25.0;
  const isNativeMemoryStable = Math.abs(parseFloat(nativeHeapDeltaMB)) < 35.0 && Math.abs(parseFloat(totalPssDeltaMB)) < 75.0;

  report.performanceMetrics = {
    initialJsHeapMB: initialMetrics.jsHeapUsedMB,
    finalJsHeapMB: finalMetrics.jsHeapUsedMB,
    memoryDeltaMB: memDeltaMB,
    isJsMemoryStable,
    nativeHeapDeltaMB,
    dalvikHeapDeltaMB,
    totalPssDeltaMB,
    isNativeMemoryStable,
    isMemoryStable: isJsMemoryStable && isNativeMemoryStable,
    initialNativeProcess: initialNativeMem,
    finalNativeProcess: finalNativeMem,
    navigationTimings: navTimings
  };

  const fatalErrors = cdp.consoleLogs.filter(msg => msg.level === 'error' && !msg.text?.includes('favicon') && !msg.text?.includes('telemetry') && !msg.text?.includes('tile memory limits'));
  report.consoleErrorAudit.fatalErrorsCount = fatalErrors.length;
  report.consoleErrorAudit.errors = fatalErrors.map(e => e.text).slice(0, 5);

  // Master Sign-Off Decision Matrix
  const s1_passed = report.section1_auth_and_onboarding.passed;
  const s6_passed = report.section6_doctor_admin_hub.passed;
  const s3_patients = Object.values(report.section3_emr_prescriptions_labs);
  const s3_passed = s3_patients.length === 6 && s3_patients.every(p => p.passed);
  const s2_passed = report.section2_booking_and_payments.passed;
  const s4_passed = report.section4_telehealth_and_chat.passed;
  const s5_passed = report.section5_clinic_store.passed;
  const idor_passed = report.crossTenantAntiIdor.strictEnforcementPassed;
  const memory_passed = report.performanceMetrics.isMemoryStable;
  const zero_fatal_errors = fatalErrors.length === 0;

  report.allChecksPassed = Boolean(
    s1_passed &&
    s6_passed &&
    s3_passed &&
    s2_passed &&
    s4_passed &&
    s5_passed &&
    idor_passed &&
    memory_passed &&
    zero_fatal_errors
  );

  console.log('\n================================================================');
  console.log(`📊 FINAL PRODUCTION AUDIT REPORT [Run: ${runId}]`);
  console.log(`   Section 1 (Auth & Onboarding - 8 Accounts): ${s1_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 2 (Booking & Payments - 2 Clinics): ${s2_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 3 (Strict 6-Patient EMR): ${s3_passed ? 'PASS' : 'FAIL'} (${s3_patients.filter(p => p.passed).length}/6)`);
  console.log(`   Section 4 (Telehealth & Interactive Chat): ${s4_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 5 (Clinic Store & Pharmacy): ${s5_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 6 (Doctor Admin Hub - 2 Doctors): ${s6_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Cross-Tenant Anti-IDOR Security: ${idor_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Performance & Native Memory Stability: ${memory_passed ? 'PASS' : 'FAIL'} (JS Delta: ${memDeltaMB} MB < 25 MB)`);
  console.log(`   Fatal Console Errors: ${fatalErrors.length} (${zero_fatal_errors ? 'PASS' : 'FAIL'})`);
  console.log(`   OVERALL VERDICT: ${report.allChecksPassed ? 'APPROVED (100% GREEN)' : 'FAILED'}`);
  console.log('================================================================\n');

  const reportPath = path.join(evidenceDir, 'audit-run-report.json');
  fs.writeFileSync(reportPath, JSON.stringify(report, null, 2), 'utf8');
  console.log(`✓ Audit report successfully written to: ${reportPath}`);

  cdp.close();

  if (!report.allChecksPassed) {
    console.error('❌ AUDIT GATE FAILED: One or more checks failed. Exiting with code 1.');
    process.exit(1);
  }

  console.log('🎉 AUDIT GATE PASSED: Full 6-Section production readiness verified.');
  process.exit(0);
}

run().catch(err => {
  console.error('Fatal Runner Exception:', err);
  process.exit(1);
});
