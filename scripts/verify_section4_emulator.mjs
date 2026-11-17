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
    if (res?.exceptionDetails) {
      console.error('EVAL EXCEPTION:', res.exceptionDetails);
    }
    return res?.result?.value;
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
  console.log('--- Connecting to Emulator CDP for Section 4 Verification ---');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP.');

  const report = {
    task1_chatScreen: null,
    task2_preCallCheck: null,
    task3_medicalQA: null,
    zeroQuestionMarks: true
  };

  // ────────────────────────────────────────────────────────────
  // TASK 1: Direct Medical Chat Screen (/mobile/telehealth/chat)
  // ────────────────────────────────────────────────────────────
  console.log('\n[1/3] Verifying Direct Medical Chat Screen (/mobile/telehealth/chat)...');
  await cdp.navigate('http://127.0.0.1/mobile/telehealth/chat?clinic_id=4');

  const chatInitial = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const input = document.getElementById('chat-input');
    const sendBtn = document.getElementById('btn-send-message');
    const filesBtn = document.getElementById('btn-open-files');
    const stickersBtn = document.getElementById('btn-open-stickers');
    const doctorName = document.querySelector('h1, h2, h3, .doctor-name')?.innerText || '';
    return {
      hasQM,
      hasInput: !!input,
      hasSendBtn: !!sendBtn,
      hasFilesBtn: !!filesBtn,
      hasStickersBtn: !!stickersBtn,
      doctorName,
      snippet: text.slice(0, 300)
    };
  })()`);
  console.log('Chat Initial Data:', chatInitial);

  // Test toggling stickers panel
  const stickerTest = await cdp.eval(`(() => {
    const btn = document.getElementById('btn-open-stickers');
    const panel = document.getElementById('chat-sticker-panel');
    if (btn) btn.click();
    const isVisible = panel && !panel.classList.contains('hidden');
    const tabs = document.querySelectorAll('.sticker-cat-tab');
    const hasQM = panel ? panel.innerText.includes('????') : false;
    return { isVisible, tabCount: tabs.length, hasQM };
  })()`);
  console.log('Sticker Panel Test:', stickerTest);

  // Send a test message
  const testMessage = 'السلام عليكم دكتور، استفسار عن مواعيد المتابعة ' + Date.now().toString().slice(-4);
  console.log('Sending message:', testMessage);

  const sendResult = await cdp.eval(`(async () => {
    const input = document.getElementById('chat-input');
    const sendBtn = document.getElementById('btn-send-message');
    if (!input || !sendBtn) return { error: 'elements missing' };
    
    // Close sticker panel if open
    const panel = document.getElementById('chat-sticker-panel');
    if (panel && !panel.classList.contains('hidden')) {
      panel.classList.add('hidden');
    }

    input.value = ${JSON.stringify(testMessage)};
    input.dispatchEvent(new Event('input', { bubbles: true }));
    
    sendBtn.click();
    
    // Poll for message to appear in stream (up to 4s)
    let messageRendered = false;
    for (let i = 0; i < 8; i++) {
      await new Promise(r => setTimeout(r, 500));
      const stream = document.getElementById('chat-scroll-container')?.innerText || '';
      if (stream.includes(${JSON.stringify(testMessage)})) {
        messageRendered = true;
        break;
      }
    }
    
    const stream = document.getElementById('chat-scroll-container')?.innerText || '';
    return { messageRendered, streamSnippet: stream.slice(-300) };
  })()`);
  console.log('Send Result:', sendResult);

  report.task1_chatScreen = {
    elementsPresent: chatInitial.hasInput && chatInitial.hasSendBtn && chatInitial.hasFilesBtn && chatInitial.hasStickersBtn,
    stickersPanelWorks: stickerTest.isVisible,
    messageSentAndAppeared: sendResult.messageRendered,
    cleanRTLAndDoctorTitle: !chatInitial.hasQM && !stickerTest.hasQM
  };
  if (chatInitial.hasQM || stickerTest.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 2: Pre-call Equipment Check (/mobile/telehealth/pre-call-check)
  // ────────────────────────────────────────────────────────────
  console.log('\n[2/3] Verifying Pre-Call Equipment Check (/mobile/telehealth/pre-call-check)...');
  await cdp.navigate('http://127.0.0.1/mobile/telehealth/pre-call-check?clinic_id=4');

  const preCallData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const hasCameraBox = document.querySelector('[id*="camera"], video, .camera-preview, [data-preview="camera"]') !== null || text.includes('الكاميرا');
    const hasMicCheck = text.includes('الميكروفون') || text.includes('الصوت');
    const hasSpeedCheck = text.includes('سرعة الاتصال') || text.includes('الإنترنت') || text.includes('الشبكة');
    const hasStartCallBtn = document.querySelector('a[href*="video-call"], button[id*="call"], [data-action="start-call"]') !== null || text.includes('بدء المكالمة') || text.includes('الانضمام');
    return {
      hasQM,
      hasCameraBox,
      hasMicCheck,
      hasSpeedCheck,
      hasStartCallBtn,
      snippet: text.slice(0, 350)
    };
  })()`);
  console.log('Pre-Call Data:', preCallData);

  report.task2_preCallCheck = {
    cameraPreviewCheck: preCallData.hasCameraBox,
    microphoneCheck: preCallData.hasMicCheck,
    networkSpeedCheck: preCallData.hasSpeedCheck,
    startCallActionPresent: preCallData.hasStartCallBtn
  };
  if (preCallData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 3: Medical Q&A Bank (/mobile/telehealth/qa)
  // ────────────────────────────────────────────────────────────
  console.log('\n[3/3] Verifying Medical Q&A Bank (/mobile/telehealth/qa)...');
  await cdp.navigate('http://127.0.0.1/mobile/telehealth/qa?clinic_id=4');

  const qaData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const hasSearchBar = document.querySelector('input[type="search"], input[placeholder*="بحث"]') !== null;
    const hasFaqItems = document.querySelectorAll('.faq-item, details, [data-faq]').length > 0 || text.includes('سؤال') || text.includes('الاستفسارات');
    const askModal = document.getElementById('ask-doctor-modal') || document.getElementById('ask-doctor-modal-wrapper');
    const hasAskBtn = document.querySelector('[onclick*="ask"], [data-modal*="ask"], #btn-ask-doctor, #btn-open-ask-modal-cta') !== null || text.includes('اطرح سؤالك') || text.includes('اسأل الطبيب');
    const anonToggle = document.querySelector('input[name*="anonymous"], input[id*="anon"]') !== null;
    return {
      hasQM,
      hasSearchBar,
      hasFaqItems,
      hasAskBtn: !!hasAskBtn,
      hasAnonymousOption: anonToggle || !!askModal,
      snippet: text.slice(0, 350)
    };
  })()`);
  console.log('Medical QA Data:', qaData);

  report.task3_medicalQA = {
    faqQuestionsRendered: qaData.hasFaqItems,
    searchAvailable: qaData.hasSearchBar,
    askDoctorModalAndAnonymousOption: qaData.hasAskBtn && qaData.hasAnonymousOption
  };
  if (qaData.hasQM) report.zeroQuestionMarks = false;

  console.log('\n========================================');
  console.log('SECTION 4 AUDIT REPORT:');
  console.log(JSON.stringify(report, null, 2));
  console.log('========================================');

  cdp.close();
}

run().catch(console.error);
