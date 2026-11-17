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
    if (res.exceptionDetails) {
      console.error('EVAL ERROR:', res.exceptionDetails);
    }
    return res.result?.value;
  }

  async navigate(url, waitMs = 2000) {
    await this.send('Page.navigate', { url });
    await new Promise(r => setTimeout(r, waitMs));
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('--- Connecting to Emulator CDP for Section 3 Verification ---');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP.');

  // Ensure active clinic is Clinic 4
  await cdp.eval(`document.cookie = "active_clinic_id=4; path=/;"`);

  const report = {
    task1_profileExclusions: null,
    task2_prescriptionsScreen: null,
    task3_labReportsScreen: null,
    task4_bloodPressureScreen: null,
    zeroQuestionMarks: true
  };

  // ────────────────────────────────────────────────────────────
  // TASK 1: Profile Exclusions (/mobile/profile)
  // ────────────────────────────────────────────────────────────
  console.log('\n[1/4] Verifying Profile Exclusions (/mobile/profile)...');
  await cdp.navigate('http://127.0.0.1/mobile/profile?clinic_id=4');
  
  const profileData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasFamilyLink = text.includes('ملفات العائلة') || text.includes('أفراد العائلة') || document.querySelector('a[href*="family"]') !== null;
    const hasRefillLink = text.includes('طلب تكرار') || text.includes('إعادة صرف') || document.querySelector('[href*="refill"]') !== null;
    const hasQM = text.includes('????');
    return { hasFamilyLink, hasRefillLink, hasQM, snippet: text.slice(0, 300) };
  })()`);
  console.log('Profile Data:', profileData);
  report.task1_profileExclusions = {
    noFamilyFiles: !profileData.hasFamilyLink,
    noRefillRequest: !profileData.hasRefillLink
  };
  if (profileData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 2: Prescriptions Screen (/mobile/profile/prescriptions)
  // ────────────────────────────────────────────────────────────
  console.log('\n[2/4] Verifying Prescriptions Screen (/mobile/profile/prescriptions)...');
  await cdp.navigate('http://127.0.0.1/mobile/profile/prescriptions?clinic_id=4');

  const rxData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    // Check doctor grouping
    const hasDoctorGroup = text.includes('د. ياسين الشريف') || text.includes('روشتات صادرة من طبيب') || text.includes('طبيب');
    const hasPatientUploadGroup = text.includes('روشتات مرفوعة') || text.includes('طبيب خارجي');
    // Check download button
    const hasDownloadBtn = text.includes('تحميل الروشتة') || document.querySelector('[href*="download"], [data-action="download"]') !== null;
    // Check no complex category tabs
    const hasCategoryTabs = document.querySelector('.category-filter-tabs') !== null;
    // Check upload modal inputs
    const uploadModal = document.getElementById('prescription-upload-modal');
    const titleInput = document.getElementById('rx-title-input');
    const fileInput = document.getElementById('prescription-file-input');
    const hasQM = text.includes('????');
    return {
      hasDoctorGroup,
      hasPatientUploadGroup,
      hasDownloadBtn,
      noComplexTabs: !hasCategoryTabs,
      modalInputs: {
        hasTitle: !!titleInput,
        hasFileInput: !!fileInput
      },
      hasQM,
      snippet: text.slice(0, 400)
    };
  })()`);
  console.log('Prescriptions Data:', rxData);
  report.task2_prescriptionsScreen = {
    groupedByDoctor: rxData.hasDoctorGroup,
    hasDownloadButton: rxData.hasDownloadBtn,
    simplifiedTabs: rxData.noComplexTabs,
    uploadModalCorrect: rxData.modalInputs.hasTitle && rxData.modalInputs.hasFileInput
  };
  if (rxData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 3: Lab Reports Screen (/mobile/profile/lab-reports)
  // ────────────────────────────────────────────────────────────
  console.log('\n[3/4] Verifying Lab Reports Screen (/mobile/profile/lab-reports)...');
  await cdp.navigate('http://127.0.0.1/mobile/profile/lab-reports?clinic_id=4');

  const labData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    // Check no doctor request button
    const hasDoctorRequestsBtn = text.includes('طلبات الطبيب للتحليل') || text.includes('طلبات الفحوصات');
    // Check no fake mock lab names
    const hasFakeAlBorg = text.includes('معامل البرج - فرع التجمع') || text.includes('كايرو سكان');
    // Check upload modal inputs (lab name and report date)
    const modal = document.getElementById('lab-upload-modal');
    const titleInput = document.getElementById('lab-title-input');
    const labNameInput = document.getElementById('lab-name-input') || document.getElementById('lab-center-input');
    const dateInput = document.getElementById('lab-date-input');
    const fileInput = document.getElementById('lab-file-input');
    const hasQM = text.includes('????');
    return {
      noDoctorRequestsBtn: !hasDoctorRequestsBtn,
      noFakeLabNames: !hasFakeAlBorg,
      modalInputs: {
        hasTitle: !!titleInput,
        hasLabName: !!labNameInput,
        hasDate: !!dateInput,
        hasFileInput: !!fileInput
      },
      hasQM,
      snippet: text.slice(0, 400)
    };
  })()`);
  console.log('Lab Reports Data:', labData);
  report.task3_labReportsScreen = {
    noDoctorRequestsBtn: labData.noDoctorRequestsBtn,
    cleanLabNamesNoFake: labData.noFakeLabNames,
    uploadModalHasLabNameAndDate: labData.modalInputs.hasLabName && labData.modalInputs.hasDate
  };
  if (labData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 4: Blood Pressure & Cardiac Emergency (/mobile/profile/blood-pressure)
  // ────────────────────────────────────────────────────────────
  console.log('\n[4/4] Verifying Blood Pressure & Emergency Banner (/mobile/profile/blood-pressure)...');
  await cdp.navigate('http://127.0.0.1/mobile/profile/blood-pressure?clinic_id=4');

  const bpData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    // Check chart and stats
    const hasChart = document.querySelector('canvas, svg, .chart-container, [id*="chart"]') !== null || text.includes('الضغط الانقباضي');
    // Check Emergency Banner & Quick Dial 123
    const hasEmergencyBanner = text.includes('طوارئ') || text.includes('123') || text.includes('إسعاف') || text.includes('حالة طارئة');
    const hasAmbulanceCall = document.querySelector('a[href^="tel:123"]') !== null;
    const hasDoctorCall = document.querySelector('a[href^="tel:"]') !== null;
    const hasQM = text.includes('????');
    return {
      hasChart,
      hasEmergencyBanner,
      hasAmbulanceCall,
      hasDoctorCall,
      hasQM,
      snippet: text.slice(0, 400)
    };
  })()`);
  console.log('Blood Pressure Data:', bpData);
  report.task4_bloodPressureScreen = {
    hasChartAndVitals: bpData.hasChart,
    hasEmergencyBanner: bpData.hasEmergencyBanner,
    hasAmbulanceButton123: bpData.hasAmbulanceCall,
    hasDoctorCallButton: bpData.hasDoctorCall
  };
  if (bpData.hasQM) report.zeroQuestionMarks = false;

  console.log('\n========================================');
  console.log('SECTION 3 AUDIT REPORT:');
  console.log(JSON.stringify(report, null, 2));
  console.log('========================================');

  cdp.close();
}

run().catch(console.error);
