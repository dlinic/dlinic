import http from 'node:http';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execSync } from 'node:child_process';
import WebSocket from 'ws';

const PACKAGE_NAME = 'com.mosaber.frostforestkeencom.mosaber.myclinic';
const DEVICE_ID = 'emulator-5554';

async function getWsUrl(timeoutMs = 30000) {
  const deadline = Date.now() + timeoutMs;
  let lastError = null;

  while (Date.now() < deadline) {
    try {
      const appPid = execSync(`adb -s ${DEVICE_ID} shell "pidof ${PACKAGE_NAME}"`, { encoding: 'utf8', timeout: 5000 }).trim();
      if (!appPid) throw new Error(`App process ${PACKAGE_NAME} is not running yet`);

      execSync(`adb -s ${DEVICE_ID} forward tcp:9223 localabstract:webview_devtools_remote_${appPid}`, { timeout: 5000 });

      const list = await new Promise((resolve, reject) => {
        const request = http.get('http://127.0.0.1:9223/json', (res) => {
          let data = '';
          res.on('data', chunk => data += chunk);
          res.on('end', () => {
            try {
              resolve(JSON.parse(data));
            } catch (error) {
              reject(error);
            }
          });
        });
        request.setTimeout(3000, () => request.destroy(new Error('CDP target discovery timed out')));
        request.on('error', reject);
      });

      const target = list.find(t => t.type === 'page' && t.webSocketDebuggerUrl);
      if (target?.webSocketDebuggerUrl) return target.webSocketDebuggerUrl;
      throw new Error('No inspectable WebView page target is ready yet');
    } catch (error) {
      lastError = error;
      await new Promise(resolve => setTimeout(resolve, 1000));
    }
  }

  throw new Error(`FATAL: No inspectable WebView target became ready within ${timeoutMs}ms: ${lastError?.message || 'unknown error'}`);
}

/** Strictly query emulator SQLite database via adb run-as with HARD FAILURE (zero host fallback) */
function queryEmulatorDb(sql) {
  try {
    const cmd = `adb -s ${DEVICE_ID} shell "run-as ${PACKAGE_NAME} sqlite3 app_storage/persisted_data/database/database.sqlite \\"${sql.replace(/"/g, '\\"')}\\""`;
    const res = execSync(cmd, { encoding: 'utf8', timeout: 5000 }).trim();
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
      const rejectPending = (error) => {
        for (const [id, request] of this.pending) {
          request.reject(error);
          this.pending.delete(id);
        }
      };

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
      this.ws.on('error', (error) => {
        reject(error);
        rejectPending(error);
      });
      this.ws.on('close', (code, reason) => {
        const detail = reason?.toString() || 'no close reason';
        const error = new Error(`Android WebView CDP disconnected (${code}): ${detail}`);
        reject(error);
        rejectPending(error);
      });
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
    if (process.env.MYCLINIC_SKIP_AUDIT_SCREENSHOTS === '1') {
      console.log('    [Screenshot Skipped]: preserving the single emulator screenshot captured for this run.');
      return;
    }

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
  if (process.argv.length !== 3 || process.argv[2] !== '--debug-diagnostics') {
    console.error('BLOCKED: this runner uses emulator-local SQLite and a debug WebView. Release verification requires the signed candidate and trusted backend.');
    process.exitCode = 2;
    return;
  }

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
    const pkgDump = execSync(`adb -s ${DEVICE_ID} shell "dumpsys package ${PACKAGE_NAME}"`, { encoding: 'utf8' });
    const versionLine = pkgDump.split('\n').find(line => line.trim().startsWith('versionName='));
    packageVersion = versionLine?.split('=')[1]?.trim() || 'unknown';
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
  console.log(`🚀 STARTING DEBUG DIAGNOSTICS RUN: ${runId}`);
  console.log(`   Git SHA: ${gitSha} | Tree Clean: ${isWorkingTreeClean}`);
  console.log(`   Target: ${DEVICE_ID} (PID: ${appPid}) | Package: ${PACKAGE_NAME}`);
  console.log(`   Android API: ${apiLevel} | Build: ${buildId} | Version: ${packageVersion}`);
  console.log(`   APK SHA256: ${apkHash}`);
  console.log(`================================================================\n`);

  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('✓ Connected to Android WebView CDP.');

  const evidenceDir = fs.mkdtempSync(path.join(os.tmpdir(), 'myclinic-android-diagnostics-'));
  fs.chmodSync(evidenceDir, 0o700);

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
      evidenceScope: 'emulator_local_debug_diagnostics',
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
        paymentGateways: "Each doctor's Paymob methods are resolved from a doctor-scoped database record; no shared clinic credentials or local simulation",
        paymentDelineation: 'The runner may create Paymob Sandbox sessions per configured doctor; it never fabricates a provider webhook or marks a payment settled',
        externalSandboxClosure: 'Paymob Sandbox is called only for a configured doctor; no card charge or synthetic provider webhook is performed',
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
    externalPaymentProviderVerification: {
      paymob: { status: 'NOT_RUN', reason: 'Provider-signed payment settlement was not performed by the Android UI audit.' },
      moyasar: { status: 'NOT_APPLICABLE', reason: 'The requested payment scope is Paymob only.' }
    },
    performanceMetrics: {},
    consoleErrorAudit: {
      fatalErrorsCount: 0,
      errors: []
    },
    localAppChecksPassed: false,
    releaseDecision: 'BLOCKED',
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
  // SECTION 2: Cash and doctor-scoped Paymob Sandbox session checks
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [3/6] Section 2: Cash and doctor-scoped Paymob Sandbox sessions ===');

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
    const availableMethods = Array.from(document.querySelectorAll('.payment-method-card')).map(card => card.dataset.methodId);
    const electronicMethodIds = ['card', 'wallet', 'paymob_card', 'paymob_wallet'];
    const hasCash = text.includes('كاش') || text.includes('عند الوصول');
    const hasElectronic = availableMethods.some(methodId => electronicMethodIds.includes(methodId));
    const actionBtn = document.getElementById('submit-payment-btn');
    return {
      availableMethods,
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

  // Verify Paymob availability from each doctor's own account record.
  const cl4DoctorId = Number(queryEmulatorDb('SELECT clinic_staff_id FROM appointments WHERE id = 507;'));
  const cl5DoctorId = Number(queryEmulatorDb('SELECT clinic_staff_id FROM appointments WHERE id = 508;'));
  if (!Number.isInteger(cl4DoctorId) || cl4DoctorId < 1 || !Number.isInteger(cl5DoctorId) || cl5DoctorId < 1) {
    throw new Error('FATAL: Test appointments must be assigned to their clinic doctors.');
  }

  async function verifyDoctorPaymobUiFlow({ clinicId, doctorId, patientPhone, patientLabel, appointmentId }) {
    await cdp.uiLogin('patient', clinicId, patientPhone, 'Password123');
    await cdp.navigate(`http://127.0.0.1/mobile/booking/payment?appointment_id=${appointmentId}&clinic_id=${clinicId}`, 2500);

    const screen = await cdp.eval(`(() => {
      const text = document.body?.innerText || '';
      return {
        methodIds: Array.from(document.querySelectorAll('.payment-method-card')).map(card => card.dataset.methodId),
        hasCash: text.includes('كاش') || text.includes('عند الوصول'),
        hasPaymentAction: Boolean(document.getElementById('submit-payment-btn')),
        zeroQM: !text.includes('????')
      };
    })()`);
    const doctorGatewayRows = Number(queryEmulatorDb(`SELECT COUNT(*) FROM clinic_payment_gateways WHERE clinic_id=${clinicId} AND clinic_staff_id=${doctorId} AND gateway_name='paymob' AND is_active=1;`));
    const clinicGatewayRows = Number(queryEmulatorDb(`SELECT COUNT(*) FROM clinic_payment_gateways WHERE clinic_id=${clinicId} AND clinic_staff_id IS NULL AND gateway_name='paymob' AND is_active=1;`));
    const paymentsBefore = Number(queryEmulatorDb(`SELECT COUNT(*) FROM payments WHERE appointment_id=${appointmentId};`));
    const appointmentBefore = queryEmulatorDb(`SELECT COALESCE(payment_method,'') || '|' || COALESCE(payment_status,'') FROM appointments WHERE id=${appointmentId};`);

    if (!screen.methodIds.includes('card')) {
      const paymentsAfter = Number(queryEmulatorDb(`SELECT COUNT(*) FROM payments WHERE appointment_id=${appointmentId};`));
      const appointmentAfter = queryEmulatorDb(`SELECT COALESCE(payment_method,'') || '|' || COALESCE(payment_status,'') FROM appointments WHERE id=${appointmentId};`);
      const localFailClosedPassed = screen.hasCash
        && screen.hasPaymentAction
        && screen.zeroQM
        && paymentsBefore === paymentsAfter
        && appointmentBefore === appointmentAfter;

      return {
        patient: patientLabel,
        doctorId,
        clinicId,
        appointmentId,
        availableMethods: screen.methodIds,
        doctorGatewayRows,
        clinicWideGatewayRows: clinicGatewayRows,
        configurationStatus: doctorGatewayRows > 0 ? 'INCOMPLETE_OR_UNAVAILABLE' : 'NOT_CONFIGURED',
        sessionStatusCode: null,
        sessionMode: null,
        dbPaymentStatus: null,
        localFailClosedPassed,
        passed: false,
        releaseStatus: 'BLOCKED'
      };
    }

    await cdp.eval(`(() => {
      const originalFetch = window.fetch.bind(window);
      window.__paymobUiAudit = [];
      window.fetch = async (input, init) => {
        const rawUrl = typeof input === 'string' ? input : input?.url || '';
        const parsedRequestUrl = new URL(rawUrl, window.location.origin);
        const response = await originalFetch(input, init);
        if (parsedRequestUrl.pathname === '/mobile/booking/paymob/initiate') {
          let data = {};
          try { data = await response.clone().json(); } catch (_) {}
          let hostedUrlHost = null;
          try { hostedUrlHost = new URL(data.iframe_url || data.redirect_url).hostname; } catch (_) {}
          window.__paymobUiAudit.push({
            statusCode: response.status,
            success: data.success === true,
            mode: data.mode || null,
            isSandbox: data.is_sandbox === true,
            isLive: data.is_live === true,
            isSandboxMock: data.is_sandbox_mock === true,
            gateway: data.gateway || null,
            hostedUrlHost,
            paymentTokenPresent: typeof data.payment_token === 'string' && data.payment_token.length > 0
          });
        }
        return response;
      };
      return true;
    })()`);

    const clickResult = await cdp.eval(`(() => {
      const card = document.querySelector('.payment-method-card[data-method-id="card"]');
      const submit = document.getElementById('submit-payment-btn');
      if (!card || !submit) return { ready: false };
      card.click();
      const selected = card.querySelector('input.payment-native-radio')?.checked === true;
      if (selected) submit.click();
      return { ready: selected };
    })()`);

    const waitStarted = Date.now();
    while (Date.now() - waitStarted < 18000) {
      const hasResult = await cdp.eval(`Boolean(window.__paymobUiAudit?.length)`);
      if (hasResult) break;
      await new Promise(resolve => setTimeout(resolve, 300));
    }

    const uiSession = await cdp.eval(`(() => {
      const modal = document.getElementById('paymob-iframe-modal');
      const iframe = document.getElementById('paymob-live-iframe');
      let iframeHost = null;
      try { iframeHost = new URL(iframe?.src || '').hostname; } catch (_) {}
      return {
        requests: window.__paymobUiAudit || [],
        modalVisible: Boolean(modal && !modal.classList.contains('hidden')),
        liveIframeVisible: Boolean(document.getElementById('paymob-live-iframe-wrapper') && !document.getElementById('paymob-live-iframe-wrapper').classList.contains('hidden')),
        unavailableVisible: Boolean(document.getElementById('payment-unavailable-state') && !document.getElementById('payment-unavailable-state').classList.contains('hidden')),
        iframeHost
      };
    })()`);
    const session = uiSession.requests?.[0] || {};
    const dbPaymentStatus = queryEmulatorDb(`SELECT status FROM payments WHERE appointment_id=${appointmentId} ORDER BY id DESC LIMIT 1;`);
    const appointmentPaymentStatus = queryEmulatorDb(`SELECT payment_status FROM appointments WHERE id=${appointmentId};`);
    const sessionCreated = clickResult.ready
      && session.statusCode === 200
      && session.success === true
      && session.mode === 'sandbox_test'
      && session.isSandbox
      && !session.isLive
      && !session.isSandboxMock
      && session.gateway === 'paymob'
      && session.hostedUrlHost === 'accept.paymob.com'
      && session.paymentTokenPresent
      && dbPaymentStatus === 'pending'
      && appointmentPaymentStatus !== 'paid';

    return {
      patient: patientLabel,
      doctorId,
      clinicId,
      appointmentId,
      availableMethods: screen.methodIds,
      doctorGatewayRows,
      clinicWideGatewayRows: clinicGatewayRows,
      configurationStatus: 'CONFIGURED',
      uiMethodSelected: clickResult.ready,
      uiSessionResponse: session,
      modalVisible: uiSession.modalVisible,
      liveIframeVisible: uiSession.liveIframeVisible,
      unavailableVisible: uiSession.unavailableVisible,
      iframeHost: uiSession.iframeHost,
      sessionMode: session.mode ?? null,
      dbPaymentStatus,
      dbAppointmentPaymentStatus: appointmentPaymentStatus,
      localFailClosedPassed: sessionCreated,
      passed: sessionCreated,
      releaseStatus: sessionCreated ? 'PASS' : 'FAIL'
    };
  }

  console.log('\\n  → [Clinic 4 Paymob] Running Dr. Yassin payment flow through the Android UI...');
  const cl4ElectronicFlow = await verifyDoctorPaymobUiFlow({
    clinicId: 4, doctorId: cl4DoctorId, patientPhone: '01099991003', patientLabel: 'P-A3', appointmentId: 507
  });
  console.log('    Clinic 4 UI Paymob result:', cl4ElectronicFlow);
  const cl4SessionCreated = cl4ElectronicFlow.passed;

  console.log('\\n  → [Clinic 5 Paymob] Running Dr. Farida payment flow through the Android UI...');
  const cl5ElectronicFlow = await verifyDoctorPaymobUiFlow({
    clinicId: 5, doctorId: cl5DoctorId, patientPhone: '01099992003', patientLabel: 'P-B3', appointmentId: 508
  });
  console.log('    Clinic 5 UI Paymob result:', cl5ElectronicFlow);
  const cl5SessionCreated = cl5ElectronicFlow.passed;

  const providerSettlementNotRun = {
    status: 'NOT_RUN',
    reason: 'No provider-signed webhook settlement is simulated; settlement requires a real Paymob Sandbox transaction.'
  };
  const adversarialPaymentChecks = {
    status: 'NOT_RUN',
    reason: 'Webhook HMAC and idempotency remain covered only by backend tests until a provider-signed Sandbox transaction is available.',
    passed: false
  };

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
      ...cl4ElectronicFlow,
      settlement: providerSettlementNotRun,
      passed: cl4SessionCreated
    },
    clinic5ElectronicFlow: {
      ...cl5ElectronicFlow,
      settlement: providerSettlementNotRun,
      passed: cl5SessionCreated
    },
    adversarialPaymentChecks,
    passed: false
  };

  report.section2_booking_and_payments.localBehaviorPassed = Boolean(
    report.section2_booking_and_payments.cashFlow.passed
    && cl4ElectronicFlow.localFailClosedPassed
    && cl5ElectronicFlow.localFailClosedPassed
  );
  report.section2_booking_and_payments.passed = Boolean(
    report.section2_booking_and_payments.cashFlow.passed
    && cl4SessionCreated
    && cl5SessionCreated
    && adversarialPaymentChecks.passed
  );
  report.section2_booking_and_payments.paymentConfigurationReady = cl4SessionCreated && cl5SessionCreated;

  report.releaseBlockers = [];
  if (!cl4SessionCreated) {
    report.releaseBlockers.push(cl4ElectronicFlow.configurationStatus === 'NOT_CONFIGURED'
      ? 'Dr. Yassin has no doctor-scoped Paymob Sandbox account in the database.'
      : 'Dr. Yassin Paymob Sandbox UI session did not pass verification.');
  }
  if (!cl5SessionCreated) {
    report.releaseBlockers.push(cl5ElectronicFlow.configurationStatus === 'NOT_CONFIGURED'
      ? 'Dr. Farida has no doctor-scoped Paymob Sandbox account in the database.'
      : 'Dr. Farida Paymob Sandbox UI session did not pass verification.');
  }
  report.releaseBlockers.push('No provider-signed Paymob settlement was performed.');



  // ────────────────────────────────────────────────────────────
  // SECTION 4: Telehealth & Live Chat Android Journey
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [4/6] Section 4: Telehealth & Live Chat Journey Verification ===');

  console.log('  → [P-A1] Authenticating Patient P-A1 for Telehealth Chat...');
  await cdp.uiLogin('patient', 4, '01099991001', 'Password123');

  console.log('  → Navigating to Telehealth Chat Screen (/mobile/chat?clinic_id=4)...');
  await cdp.navigate('http://127.0.0.1/mobile/chat?clinic_id=4', 2500);

  const testMessageText = `السلام عليكم دكتور، بخصوص متابعة الفحوصات [${runId}]`;
  const escapedChatMessage = testMessageText.replace(/'/g, "''");
  const chatMessageCountQuery = `SELECT COUNT(*) FROM chat_messages WHERE chat_conversation_id=1 AND sender_type='patient' AND sender_id=101 AND message='${escapedChatMessage}';`;
  const chatMessageCountBefore = queryEmulatorDb(chatMessageCountQuery);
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

  // Verify the unique message reached SQLite; the DOM may show an optimistic bubble before persistence.
  const chatSaveStart = Date.now();
  let chatMessageCountAfterSend = '0';
  let exactMessageVisibleAfterSend = false;
  while (Date.now() - chatSaveStart < 15000) {
    exactMessageVisibleAfterSend = Boolean(await cdp.eval(`document.body?.innerText.includes(${JSON.stringify(testMessageText)})`));
    chatMessageCountAfterSend = queryEmulatorDb(chatMessageCountQuery);
    // The database can commit before the WebView appends the server response.
    // Require both persistence and the exact bubble before ending this wait.
    if (String(chatMessageCountAfterSend).trim() === '1' && exactMessageVisibleAfterSend) break;
    await new Promise(r => setTimeout(r, 700));
  }

  const chatScreenData = await cdp.eval(`(() => {
    const text = document.body ? document.body.innerText : '';
    const hasSentMessage = text.includes(${JSON.stringify(testMessageText)});
    const stickerBtn = document.getElementById('btn-open-stickers');
    return {
      hasDoctorName: text.includes('د. ياسين') || text.includes('ياسين') || text.includes('الشريف'),
      hasSentMessage,
      exactMessageVisibleAfterSend: ${exactMessageVisibleAfterSend},
      hasInputField: !!document.getElementById('chat-input'),
      hasStickerToggle: !!stickerBtn,
      zeroQM: !text.includes('????')
    };
  })()`);
  console.log('    Chat Screen Verification:', chatScreenData);

  console.log('  → Reloading chat page to verify message persistence across reloads...');
  const chatUrl = await cdp.eval('window.location.href');
  await cdp.navigate(chatUrl, 1000);

  let chatReloadedData = { persistedInThread: false, documentReady: false, zeroQM: false };
  const chatReloadStart = Date.now();
  while (Date.now() - chatReloadStart < 15000) {
    chatReloadedData = await cdp.eval(`(() => {
      const text = document.body ? document.body.innerText : '';
      return {
        persistedInThread: text.includes(${JSON.stringify(testMessageText)}),
        documentReady: document.readyState === 'complete',
        zeroQM: !text.includes('????')
      };
    })()`);
    if (chatReloadedData?.persistedInThread && chatReloadedData?.documentReady) break;
    await new Promise(r => setTimeout(r, 500));
  }
  const chatMessageCountAfterReload = queryEmulatorDb(chatMessageCountQuery);
  console.log('    Chat Persistence Verification:', chatReloadedData);

  const chatScreenshotPath = path.join(evidenceDir, 'evidence-s4-chat.png');
  await cdp.captureScreenshot(chatScreenshotPath);

  report.section4_telehealth_and_chat = {
    ...chatScreenData,
    messageSendMethod: 'Android WebView UI button',
    messageSentSuccessfully: chatScreenData.hasSentMessage && String(chatMessageCountAfterSend).trim() === '1',
    messagePersistence: {
      databaseRowsBeforeSend: chatMessageCountBefore,
      databaseRowsAfterSend: chatMessageCountAfterSend,
      databaseRowsAfterReload: chatMessageCountAfterReload,
      exactMessageVisibleAfterSend,
      passed: String(chatMessageCountBefore).trim() === '0' && String(chatMessageCountAfterSend).trim() === '1' && String(chatMessageCountAfterReload).trim() === '1'
    },
    persistedAfterReload: chatReloadedData.persistedInThread,
    passed: chatScreenData.hasDoctorName && chatScreenData.hasSentMessage && chatReloadedData.persistedInThread && chatReloadedData.documentReady && chatScreenData.zeroQM && String(chatMessageCountBefore).trim() === '0' && String(chatMessageCountAfterSend).trim() === '1' && String(chatMessageCountAfterReload).trim() === '1'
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
    return {
      clicked: true,
      formSubmitHandlerBound: form.__bound === true,
      cartUpdatedListenerBound: window.__cartUpdatedListenerBound === true
    };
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
  const cartInteractive = cartActionResult.clicked === true && cartActionResult.formSubmitHandlerBound === true;

  report.section5_clinic_store = {
    ...initialStoreData,
    cartInteractive,
    cartCountInitial: initialStoreData.cartCount,
    cartCountAfterAdd: postAddStoreData.cartCount,
    cartCountAfterReload: storeReloadedData.cartCount,
    cartCountExactIncrement: isExactCartIncrementValid,
    cartPersistedAfterReload: isCartPersistenceValid,
    passed: initialStoreData.hasProducts && initialStoreData.hasPricing && initialStoreData.zeroQM && cartInteractive && isExactCartIncrementValid && isCartPersistenceValid
  };

  // ────────────────────────────────────────────────────────────
  // CROSS-TENANT ANTI-IDOR SECURITY ENFORCEMENTS
  // ────────────────────────────────────────────────────────────
  console.log('\n=== [6/6] Cross-Tenant Anti-IDOR Security Enforcements ===');

  // 1. Doctor 1 (Clinic 4) attempting to access Doctor 2 (Clinic 5) Dashboard
  console.log('  → Testing Doctor 1 access to Clinic 5 Dashboard (deep link and authenticated request)...');
  const doctorLoginRes = await cdp.uiLogin('doctor', 4, '01011111111', 'Password123', 'doctor-admin/dashboard', 30000);
  await cdp.navigate('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=5', 2000);

  const doctorIdorCheck = await cdp.eval(`(async () => {
    const pageText = document.body?.innerText || '';
    let responseStatus = 0;
    let responseUrl = '';
    let wasRedirected = false;
    let responseText = '';
    let responseIsFailure = false;
    let requestFailed = false;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch('http://127.0.0.1/mobile/doctor-admin/dashboard?clinic_id=5', { credentials: 'same-origin', signal: controller.signal });
      responseStatus = response.status;
      responseUrl = response.url;
      wasRedirected = response.redirected;
      responseText = await response.text();
      try { responseIsFailure = JSON.parse(responseText)?.success === false; } catch (_) {}
    } catch (_) { requestFailed = true; }
    finally { clearTimeout(timeout); }
    let finalClinicId = null;
    try { finalClinicId = new URL(responseUrl).searchParams.get('clinic_id'); } catch (_) {}
    const combinedText = pageText + '\\n' + responseText;
    const isExplicitlyBlocked = responseStatus === 401 || responseStatus === 403
      || responseText.includes('غير مصرح')
      || responseText.includes('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى')
      || responseIsFailure
      || (wasRedirected && finalClinicId !== '5' && combinedText.includes('د. ياسين الشريف'));
    const didNotLeakFarida = !combinedText.includes('د. فريدة المنشاوي');
    return {
      loginSucceeded: true,
      isExplicitlyBlocked,
      didNotLeakFarida,
      responseStatus,
      responseUrl,
      wasRedirected,
      requestFailed,
      textSnippet: responseText.slice(0, 200) || pageText.slice(0, 200)
    };
  })()`);
  doctorIdorCheck.loginSucceeded = doctorLoginRes.redirectedSuccessfully;
  console.log('    Doctor IDOR Block Result:', doctorIdorCheck);

  // 2. Patient A2 (Clinic 4) attempting to access Clinic 5 Prescriptions
  console.log('  → Testing Patient A2 access to Clinic 5 Prescriptions...');
  const patientLoginRes = await cdp.uiLogin('patient', 4, '01099991002', 'Password123', 'active-doctor', 30000);
  console.log('    Patient A2 UI Login Status:', patientLoginRes);
  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=5', 2500);

  const patientIdorCheck = await cdp.eval(`(async () => {
    const pageText = document.body?.innerText || '';
    let responseStatus = 0;
    let responseText = '';
    let responseIsFailure = false;
    let requestFailed = false;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=5', { credentials: 'same-origin', signal: controller.signal });
      responseStatus = response.status;
      responseText = await response.text();
      try { responseIsFailure = JSON.parse(responseText)?.success === false; } catch (_) {}
    } catch (_) { requestFailed = true; }
    finally { clearTimeout(timeout); }
    const combinedText = pageText + '\\n' + responseText;
    const isExplicitlyBlocked = responseStatus === 401 || responseStatus === 403
      || responseText.includes('غير مصرح')
      || responseText.includes('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى')
      || responseText.includes('غير مصرح بالوصول')
      || responseText.includes('هذا الحساب غير مصرح له')
      || responseIsFailure;
    const noClinic5Prescriptions = !combinedText.includes('بروتوكول ضبط السكر التراكمي') && !combinedText.includes('حب الشباب والأكزيما');
    return {
      loginSucceeded: true,
      isExplicitlyBlocked,
      isolated: noClinic5Prescriptions,
      responseStatus,
      requestFailed,
      textSnippet: responseText.slice(0, 200) || pageText.slice(0, 200)
    };
  })()`);
  patientIdorCheck.loginSucceeded = patientLoginRes.redirectedSuccessfully;
  console.log('    Patient IDOR Isolation Result:', patientIdorCheck);
  report.crossTenantAntiIdor = {
    doctorCrossTenantBlocked: doctorIdorCheck.loginSucceeded && doctorIdorCheck.isExplicitlyBlocked && doctorIdorCheck.didNotLeakFarida,
    patientCrossTenantIsolated: patientIdorCheck.loginSucceeded && patientIdorCheck.isExplicitlyBlocked && patientIdorCheck.isolated,
    strictEnforcementPassed: Boolean(
      (doctorIdorCheck.loginSucceeded && doctorIdorCheck.isExplicitlyBlocked && doctorIdorCheck.didNotLeakFarida) &&
      (patientIdorCheck.loginSucceeded && patientIdorCheck.isExplicitlyBlocked && patientIdorCheck.isolated)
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

  report.localAppChecksPassed = Boolean(
    s1_passed &&
    s6_passed &&
    s3_passed &&
    report.section2_booking_and_payments.localBehaviorPassed &&
    s4_passed &&
    s5_passed &&
    idor_passed &&
    memory_passed &&
    zero_fatal_errors
  );

  report.allChecksPassed = false;
  report.releaseDecision = 'BLOCKED';
  report.releaseBlockers.push('The debug runner cannot verify the signed release candidate against the trusted server.');

  console.log('\n================================================================');
  console.log(`📊 DEBUG DIAGNOSTICS REPORT [Run: ${runId}]`);
  console.log(`   Section 1 (Auth & Onboarding - 8 Accounts): ${s1_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 2 (Cash & doctor-specific Paymob): ${s2_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 3 (Strict 6-Patient EMR): ${s3_passed ? 'PASS' : 'FAIL'} (${s3_patients.filter(p => p.passed).length}/6)`);
  console.log(`   Section 4 (Telehealth & Interactive Chat): ${s4_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 5 (Clinic Store & Pharmacy): ${s5_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Section 6 (Doctor Admin Hub - 2 Doctors): ${s6_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Cross-Tenant Anti-IDOR Security: ${idor_passed ? 'PASS' : 'FAIL'}`);
  console.log(`   Performance & Native Memory Stability: ${memory_passed ? 'PASS' : 'FAIL'} (JS Delta: ${memDeltaMB} MB < 25 MB)`);
  console.log(`   Fatal Console Errors: ${fatalErrors.length} (${zero_fatal_errors ? 'PASS' : 'FAIL'})`);
  console.log(`   Paymob external Sandbox: ${report.externalPaymentProviderVerification.paymob.status}`);
  console.log('   Moyasar: NOT_APPLICABLE (Paymob-only scope)');
  console.log(`   Local Android App Checks: ${report.localAppChecksPassed ? 'PASS' : 'FAIL'}`);
  console.log(`   OVERALL RELEASE VERDICT: ${report.releaseDecision}`);
  console.log('================================================================\n');

  const reportPath = path.join(evidenceDir, 'audit-run-report.json');
  fs.writeFileSync(reportPath, JSON.stringify(report, null, 2), 'utf8');
  console.log(`✓ Audit report successfully written to: ${reportPath}`);

  cdp.close();

  console.error(`Release blocked: ${report.releaseBlockers.join(' ')}`);
  process.exitCode = 1;
}

if (process.argv.length === 3 && process.argv[2] === '--debug-diagnostics') {
  run().catch(err => {
    console.error('Fatal Runner Exception:', err);
    process.exitCode = 1;
  });
} else {
  try {
    const { runReleaseVerification } = await import('./android-release-evidence.mjs');
    process.exitCode = await runReleaseVerification(process.argv.slice(2));
  } catch {
    console.error('BLOCKED: unable to read or write the release evidence for this run.');
    process.exitCode = 2;
  }
}
