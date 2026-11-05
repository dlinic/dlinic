import asyncio
import json
import urllib.request
import websockets
import sys
import time
import os
import base64

TARGET_HOST = "http://localhost:8002"
TARGET_URL = "http://localhost:8002/mobile/login?return_to=http%3A%2F%2Flocalhost%3A8002%2Fmobile%2Ftelehealth%2Fchat"

class AdversarialCDPTester:
    def __init__(self):
        self.ws = None
        self.msg_id = 0
        self.findings = []

    def record_finding(self, severity, title, description, recommendation):
        self.findings.append({
            "severity": severity,
            "title": title,
            "description": description,
            "recommendation": recommendation
        })
        print(f"\n🚨 [{severity}] {title}\n   -> {description}")

    async def connect(self):
        if self.ws and not self.ws.closed:
            try:
                await self.ws.close()
            except Exception:
                pass
        req = urllib.request.urlopen("http://127.0.0.1:9222/json")
        data = json.loads(req.read().decode())
        page = [p for p in data if p.get('type') == 'page'][0]
        self.ws_url = page['webSocketDebuggerUrl']
        print(f"[CDP] Connecting to {self.ws_url}...")
        self.ws = await websockets.connect(self.ws_url, max_size=10_000_000, ping_interval=None)
        await self.send("Runtime.enable")
        await self.send("Page.enable")
        await self.send("DOM.enable")

    async def send(self, method, params=None):
        for attempt in range(3):
            try:
                if not self.ws or self.ws.closed:
                    await self.connect()
                self.msg_id += 1
                payload = {"id": self.msg_id, "method": method, "params": params or {}}
                await self.ws.send(json.dumps(payload))
                while True:
                    resp = json.loads(await asyncio.wait_for(self.ws.recv(), timeout=15.0))
                    if resp.get('id') == self.msg_id:
                        return resp.get('result', {})
            except Exception as e:
                print(f"   [Notice: devtools reconnecting ({attempt+1}/3): {e}]")
                await asyncio.sleep(1.0)
                await self.connect()
        raise Exception("Devtools connection failed after 3 retries")

    async def evaluate(self, expression):
        res = await self.send("Runtime.evaluate", {
            "expression": expression,
            "returnByValue": True,
            "awaitPromise": True
        })
        if "exceptionDetails" in res:
            raise Exception(f"JS Exception: {res['exceptionDetails']}")
        return res.get("result", {}).get("value")

    async def navigate(self, url):
        print(f"\n--> [Navigating] {url}")
        await self.send("Page.navigate", {"url": url})
        await asyncio.sleep(2.0)
        for _ in range(20):
            try:
                state = await self.evaluate("document.readyState")
                if state == "complete":
                    break
            except Exception:
                await self.connect()
            await asyncio.sleep(0.5)

    async def take_screenshot(self, output_path):
        res = await self.send("Page.captureScreenshot", {"format": "png"})
        data = res.get("data")
        if data:
            os.makedirs(os.path.dirname(output_path), exist_ok=True)
            with open(output_path, "wb") as f:
                f.write(base64.b64decode(data))
            print(f"📸 Screenshot saved to: {output_path}")

    async def run_adversarial_suite(self):
        print("=================================================================")
        print("💥 STARTING ADVERSARIAL E2E TEST ON ANDROID SIMULATOR")
        print("=================================================================")

        await self.connect()
        await self.navigate(TARGET_URL)

        # -------------------------------------------------------------
        # TEST 1: Inspect Target URL & Query Params
        # -------------------------------------------------------------
        print("\n--- [Audit 1: Initial URL & Open Redirect Context] ---")
        current_url = await self.evaluate("window.location.href")
        print(f"Current URL: {current_url}")
        
        has_return_to = await self.evaluate("new URLSearchParams(window.location.search).has('return_to')")
        return_to_val = await self.evaluate("new URLSearchParams(window.location.search).get('return_to')")
        print(f"Query return_to: {return_to_val}")

        # Check if form preserves or inspects return_to
        form_handles_return_to = await self.evaluate("""
            (() => {
                const form = document.getElementById('login-form');
                const scriptText = Array.from(document.querySelectorAll('script')).map(s => s.textContent || s.src).join(' ');
                const hasReturnToInput = !!document.querySelector('input[name="return_to"]');
                return { hasReturnToInput, formAction: form?.action };
            })()
        """)
        print(f"Form handles return_to: {form_handles_return_to}")
        if not form_handles_return_to['hasReturnToInput']:
            self.record_finding(
                "High",
                "المصادقة تفقد معلمة التوجيه return_to في الواجهة (Missing Redirect Context)",
                "شاشة تسجيل الدخول تلقت معيار return_to=.../telehealth/chat لكن نموذج الدخول لا يحتوي على حقل مخفي له، وكود JavaScript (loginPage.js) يتجاهله تماماً ويوجه المستخدم دائماً إلى /mobile/active-doctor.",
                "قراءة معلمة return_to وتمريرها بعد التحقق من أنها مسار محلي آمن لمنع ثغرات Open Redirect (Local URL validation)."
            )

        # -------------------------------------------------------------
        # TEST 2: Header Cleanliness & Design Tokens Check
        # -------------------------------------------------------------
        print("\n--- [Audit 2: Header Cleanliness & Design System Tokens] ---")
        header_check = await self.evaluate("""
            (() => {
                const header = document.querySelector('header, .preauth-header, [role="banner"]');
                const themeBtns = document.querySelectorAll('#theme-toggle-btn, [data-action="toggle-theme"]');
                const langBtns = document.querySelectorAll('#lang-switcher-btn, [data-action="switch-lang"]');
                const dir = document.documentElement.getAttribute('dir');
                const font = window.getComputedStyle(document.body).fontFamily;
                
                let themeInHeader = false;
                let langInHeader = false;
                themeBtns.forEach(b => { if (header?.contains(b)) themeInHeader = true; });
                langBtns.forEach(b => { if (header?.contains(b)) langInHeader = true; });

                return {
                    hasHeader: !!header,
                    themeInHeader,
                    langInHeader,
                    dir,
                    font,
                    bodyClasses: document.body.className
                };
            })()
        """)
        print(f"Header & Design system check: {header_check}")
        if header_check['themeInHeader'] or header_check['langInHeader']:
            self.record_finding(
                "Medium",
                "أزرار تبديل الثيم أو اللغة تظهر داخل هيدر المصادقة",
                "هيدر الشاشة يحتوي على عناصر تحكم بالثيم أو اللغة تخالف مواصفات الشاشات المعتمدة النظيفة (Clean Header Invariant).",
                "إخفاء أي سويتشات ثيم أو لغة من الهيدر وضمان ظهورها فقط في شاشة الإعدادات والتفضيلات."
            )
        else:
            print("✅ Header is strictly clean: Zero theme/lang switchers in header.")

        # -------------------------------------------------------------
        # TEST 3: Adversarial Input Attacks on Login Form
        # -------------------------------------------------------------
        print("\n--- [Audit 3: Adversarial Input Handling (XSS, SQLi, Tampering)] ---")

        # Attack 3.1: Empty submission
        print("-> Submitting empty form...")
        empty_res = await self.evaluate("""
            (async () => {
                const form = document.getElementById('login-form');
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                phone.value = '';
                pass.value = '';
                btn.click();
                await new Promise(r => setTimeout(r, 400));
                const phoneErr = document.querySelector('[data-field-error="phone"], .field-error, .text-red-500')?.textContent;
                return { phoneErr };
            })()
        """)
        print(f"   Empty submission error: {empty_res['phoneErr']}")

        # Attack 3.2: Malformed Egyptian Phone (short, invalid prefix)
        print("-> Submitting malformed phone numbers...")
        bad_phones = ["01912345678", "0233445566", "not-a-number", "010123"]
        for bp in bad_phones:
            res = await self.evaluate(f"""
                (async () => {{
                    const phone = document.getElementById('login-phone-input');
                    const pass = document.getElementById('login-password-input');
                    const btn = document.getElementById('login-submit-btn');
                    phone.value = '{bp}';
                    pass.value = 'Secret123!';
                    btn.click();
                    await new Promise(r => setTimeout(r, 400));
                    const err = document.querySelector('[data-field-error="phone"], .field-error, .text-red-500')?.textContent;
                    return {{ phone: '{bp}', err }};
                }})()
            """)
            print(f"   Phone: {res['phone']} -> Validation: {res['err']}")

        # Attack 3.3: SQL Injection Payload in Phone
        print("-> Injecting SQLi payload in phone field...")
        sqli_res = await self.evaluate("""
            (async () => {
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                phone.value = "01099248764' OR '1'='1";
                pass.value = "' OR '1'='1";
                btn.click();
                await new Promise(r => setTimeout(r, 600));
                const err = document.querySelector('[data-field-error="phone"], .field-error, .text-red-500')?.textContent;
                return { err };
            })()
        """)
        print(f"   SQLi rejection: {sqli_res['err']}")

        # Attack 3.4: XSS Payload injection
        print("-> Injecting XSS payload in input fields...")
        xss_res = await self.evaluate("""
            (async () => {
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                phone.value = "<script>window.__xss_leaked=true;</script>";
                pass.value = "<img src=x onerror=window.__xss_leaked=true>";
                btn.click();
                await new Promise(r => setTimeout(r, 500));
                return { xssExecuted: window.__xss_leaked === true };
            })()
        """)
        print(f"   XSS executed: {xss_res['xssExecuted']}")
        if xss_res['xssExecuted']:
            self.record_finding("Critical", "ثغرة Cross-Site Scripting (XSS)", "تم تنفيذ كود JavaScript محقون في حقول تسجيل الدخول داخل المتصفح!", "تطبيق htmlspecialchars والتعقيم الإلزامي لكافة المدخلات.");
        else:
            print("   ✅ Zero XSS execution detected.")

        # Attack 3.5: Non-existent Phone Number
        print("-> Submitting valid format but unregistered phone...")
        unreg_res = await self.evaluate("""
            (async () => {
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                phone.value = "01019998877";
                pass.value = "Password123*";
                btn.click();
                await new Promise(r => setTimeout(r, 1500));
                const toast = document.querySelector('.toast, [role="alert"], .notification-toast')?.textContent;
                const fieldErr = document.querySelector('[data-field-error="phone"], .field-error, .text-red-500')?.textContent;
                return { toast, fieldErr };
            })()
        """)
        print(f"   Unregistered phone response: {unreg_res}")

        # -------------------------------------------------------------
        # TEST 4: Valid Login Submission & Redirect Verification
        # -------------------------------------------------------------
        print("\n--- [Audit 4: Valid Login & Return-To Redirect Behavior] ---")
        login_res = await self.evaluate("""
            (async () => {
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                phone.value = "01099248764";
                pass.value = "mosaber305";
                btn.click();
                
                // Monitor URL changes over 3 seconds
                let initialUrl = window.location.href;
                await new Promise(r => setTimeout(r, 2000));
                return {
                    initialUrl,
                    finalUrl: window.location.href,
                    storageToken: sessionStorage.getItem('patient_token') || localStorage.getItem('patient_token'),
                    activeClinic: sessionStorage.getItem('active_clinic_id') || localStorage.getItem('active_clinic_id')
                };
            })()
        """)
        print(f"   Login outcome: {login_res}")
        await asyncio.sleep(2.0)
        final_post_login_url = await self.evaluate("window.location.href")
        print(f"   Final Browser URL after login: {final_post_login_url}")

        if "telehealth/chat" not in final_post_login_url:
            self.record_finding(
                "High",
                "انقطاع تدفق التوجيه (Broken Deep-Link & return_to Workflow)",
                f"المستخدم حاول الدخول إلى شاشة المحادثة (/mobile/telehealth/chat) وتم توجيهه للدخول مع return_to، ولكن بعد إدخال البيانات بنجاح تم تحويله إلى '{final_post_login_url}' وتم إهمال وجهته الأصلية بالكامل!",
                "تحديث loginPage.js ليفحص وجود معلمة return_to بعد نجاح تسجيل الدخول وتحويل المريض إليها مباشرة إذا كانت تبدأ بـ /mobile أو تطابق نفس النطاق."
            )
        else:
            print("   ✅ Successfully redirected to return_to destination!")

        # -------------------------------------------------------------
        # TEST 5: Telehealth Chat Screen Audit (/mobile/telehealth/chat)
        # -------------------------------------------------------------
        print("\n--- [Audit 5: Telehealth Chat Screen Live Audit] ---")
        await self.navigate("http://localhost:8002/mobile/telehealth/chat")
        
        chat_dom = await self.evaluate("""
            (() => {
                const chatContainer = document.querySelector('#chat-container, .chat-thread, [data-chat-window]');
                const messageInput = document.querySelector('#chat-message-input, input[name="message"], textarea[name="message"]');
                const sendBtn = document.querySelector('#send-message-btn, button[type="submit"]');
                const fileInput = document.querySelector('input[type="file"]');
                const messages = document.querySelectorAll('.chat-bubble, .message-bubble, [data-message-id]');
                const header = document.querySelector('header, .mobile-header');
                
                return {
                    hasChatContainer: !!chatContainer,
                    hasMessageInput: !!messageInput,
                    hasSendBtn: !!sendBtn,
                    hasFileInput: !!fileInput,
                    messageCount: messages.length,
                    pageTitle: document.title,
                    currentUrl: window.location.href
                };
            })()
        """)
        print(f"   Chat DOM Audit: {chat_dom}")

        # -------------------------------------------------------------
        # TEST 6: Section 2 Booking Wizard Audit (/mobile/booking)
        # -------------------------------------------------------------
        print("\n--- [Audit 6: Section 2 Booking Flow Live Audit] ---")
        await self.navigate("http://localhost:8002/mobile/booking")

        booking_dom = await self.evaluate("""
            (() => {
                const services = document.querySelectorAll('.service-card, [data-service-id]');
                const calendar = document.querySelector('#calendar-strip, .date-strip, [data-calendar]');
                const slots = document.querySelectorAll('.time-slot, [data-slot]');
                const nextBtn = document.querySelector('#booking-next-btn, .booking-action-btn');

                return {
                    url: window.location.href,
                    title: document.title,
                    servicesCount: services.length,
                    hasCalendar: !!calendar,
                    slotsCount: slots.length,
                    hasNextBtn: !!nextBtn
                };
            })()
        """)
        print(f"   Booking Wizard Audit: {booking_dom}")

        # -------------------------------------------------------------
        # TEST 7: Appointments Screen Audit (/mobile/appointments)
        # -------------------------------------------------------------
        print("\n--- [Audit 7: Appointments History Screen Audit] ---")
        await self.navigate("http://localhost:8002/mobile/appointments")

        appointments_dom = await self.evaluate("""
            (() => {
                const upcomingCards = document.querySelectorAll('[data-status="confirmed"], .appointment-card');
                const tabs = document.querySelectorAll('[role="tab"], .filter-tab');
                return {
                    url: window.location.href,
                    title: document.title,
                    appointmentsCount: upcomingCards.length,
                    tabsCount: tabs.length
                };
            })()
        """)
        print(f"   Appointments Screen Audit: {appointments_dom}")

        # -------------------------------------------------------------
        # Evidence Screenshot
        # -------------------------------------------------------------
        screenshot_path = "/home/mosaber/.gemini/antigravity/brain/75b990a5-229e-45ec-96b0-41aa3fca29af/simulator_verified_screen.png"
        await self.take_screenshot(screenshot_path)

        print("\n=================================================================")
        print(f"🏁 AUDIT COMPLETE: Discovered {len(self.findings)} findings.")
        print("=================================================================")

if __name__ == "__main__":
    tester = AdversarialCDPTester()
    asyncio.run(tester.run_adversarial_suite())
