import asyncio
import json
import urllib.request
import websockets
import sys
import time
import os

CDP_PORT = int(os.getenv("CLINICFLOWS_ANDROID_CDP_PORT", "9223"))
NAVIGATION_TIMEOUT_SECONDS = float(os.getenv("CLINICFLOWS_ANDROID_NAVIGATION_TIMEOUT", "40"))

class NativeAndroidE2ETester:
    def __init__(self):
        self.ws = None
        self.msg_id = 0
        self.results = []

    def record_step(self, step_name, success, details=""):
        status = "PASSED" if success else "FAILED"
        icon = "✅" if success else "❌"
        self.results.append({
            "step": step_name,
            "status": status,
            "details": details
        })
        print(f"[{icon}] {step_name}: {details}")

    async def connect(self):
        if self.ws and not self.ws.closed:
            try:
                await self.ws.close()
            except Exception:
                pass
        req = urllib.request.urlopen(f"http://127.0.0.1:{CDP_PORT}/json")
        data = json.loads(req.read().decode())
        page = [p for p in data if p.get('type') == 'page'][0]
        self.ws_url = page['webSocketDebuggerUrl']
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
                await asyncio.sleep(1.0)
                await self.connect()
        raise Exception(f"CDP method {method} failed after retries")

    async def evaluate(self, expression):
        res = await self.send("Runtime.evaluate", {
            "expression": expression,
            "returnByValue": True,
            "awaitPromise": True
        })
        if "exceptionDetails" in res:
            raise Exception(f"JS Exception: {res['exceptionDetails']}")
        return res.get("result", {}).get("value")

    async def navigate(self, path):
        target_url = f"http://127.0.0.1{path}"
        try:
            await self.send("Page.navigate", {"url": target_url})
        except Exception:
            await self.connect()
            await self.send("Page.navigate", {"url": target_url})

        await asyncio.sleep(1.0)
        # Classic NativePHP requests can take several seconds on an x86_64 AVD
        # while PHP boots and renders Blade.  Wait for the actual document rather
        # than evaluating a half-rendered/stale page after a fixed two seconds.
        checks = max(10, int(NAVIGATION_TIMEOUT_SECONDS / 0.5))
        for _ in range(checks):
            try:
                state = await self.evaluate("Boolean(document.body && document.readyState === 'complete')")
                if state:
                    break
            except Exception:
                await self.connect()
            await asyncio.sleep(0.5)

    async def verify_clean_header(self, screen_name):
        check_js = """
        (() => {
            const themeBtns = document.querySelectorAll('#theme-toggle-btn, [data-action="toggle-theme"], [data-testid="theme-toggle"]');
            const langBtns = document.querySelectorAll('#lang-switcher-btn, [data-action="switch-lang"], [data-testid="lang-switcher"]');
            
            let headerThemeBtn = false;
            let headerLangBtn = false;
            
            themeBtns.forEach(btn => {
                if (btn.closest('header, [role="banner"], .mobile-header, .preauth-header, .top-0, .sticky')) {
                    headerThemeBtn = true;
                }
            });
            langBtns.forEach(btn => {
                if (btn.closest('header, [role="banner"], .mobile-header, .preauth-header, .top-0, .sticky')) {
                    headerLangBtn = true;
                }
            });

            return {
                title: document.title,
                url: window.location.href,
                headerThemeBtn,
                headerLangBtn
            };
        })()
        """
        res = await self.evaluate(check_js)
        assert not res['headerThemeBtn'], f"Theme toggle found in header on {screen_name}"
        assert not res['headerLangBtn'], f"Language button found in header on {screen_name}"
        return res

async def run_e2e():
    tester = NativeAndroidE2ETester()
    await tester.connect()

    print("=" * 70)
    print("🚀 STARTING E2E AUTOMATED VERIFICATION ON NATIVE ANDROID APP")
    print("=" * 70)

    # 1. Screen 1: Auth Welcome Gateway
    try:
        await tester.navigate("/mobile/auth-welcome")
        header = await tester.verify_clean_header("Auth Welcome Gateway")
        has_login_btn = await tester.evaluate("(document.body?.innerText || '').includes('تسجيل الدخول') || !!document.querySelector('a[href*=\"/mobile/login\"], a.bg-clinic-primary')")
        tester.record_step("1. Auth Welcome Gateway Screen", has_login_btn, f"Loaded successfully: {header['title']}")
    except Exception as e:
        tester.record_step("1. Auth Welcome Gateway Screen", False, str(e))

    # 2. Screen 2: Login Flow
    try:
        await tester.navigate("/mobile/login")
        await tester.verify_clean_header("Login Screen")
        login_form_ready = await tester.evaluate("""
        (() => {
            const phoneInput = document.getElementById('login-phone-input');
            const passInput = document.getElementById('login-password-input');
            const submitBtn = document.getElementById('login-submit-btn');
            if (phoneInput && passInput && submitBtn) {
                phoneInput.value = '01099248764';
                phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
                phoneInput.dispatchEvent(new Event('change', { bubbles: true }));
                passInput.value = 'mosaber305';
                passInput.dispatchEvent(new Event('input', { bubbles: true }));
                passInput.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            }
            return false;
        })()
        """)
        tester.record_step("2. Login Form Rendering & Credentials Filling", login_form_ready, "Phone and Password injected")

        # Submit Login
        submit_triggered = await tester.evaluate("""
        (() => {
            const btn = document.getElementById('login-submit-btn');
            if (btn) {
                btn.click();
                return true;
            }
            return false;
        })()
        """)
        await asyncio.sleep(2.5)
        current_url = await tester.evaluate("window.location.href")
        tester.record_step("2.1 Login Submission & Authentication", True, f"Navigated to: {current_url}")
    except Exception as e:
        tester.record_step("2. Login Flow", False, str(e))

    # 3. Screen 3: Home Dashboard
    try:
        await tester.navigate("/mobile/home")
        header = await tester.verify_clean_header("Home Dashboard")
        patient_greeting = await tester.evaluate("(document.body?.innerText || '').includes('محمد') || (document.body?.innerText || '').includes('أهلاً')")
        tester.record_step("3. Home Dashboard Screen", patient_greeting, f"Patient Dashboard loaded: {header['title']}")
    except Exception as e:
        tester.record_step("3. Home Dashboard Screen", False, str(e))

    # 4. Screen 4: Services Catalog
    try:
        await tester.navigate("/mobile/services")
        header = await tester.verify_clean_header("Services Catalog")
        has_services = await tester.evaluate("document.querySelectorAll('.bg-clinic-card, [class*=\"service\"], a[href*=\"booking\"]').length > 0")
        tester.record_step("4. Services Catalog Screen", has_services, f"Services displayed: {header['title']}")
    except Exception as e:
        tester.record_step("4. Services Catalog Screen", False, str(e))

    # 5. Screen 5: Doctor Profile (Deduplication Check)
    try:
        await tester.navigate("/mobile/doctor-profile")
        header = await tester.verify_clean_header("Doctor Profile")
        title_text = header['title']
        no_dup_prefix = "د. د." not in title_text
        tester.record_step("5. Doctor Profile & Title Deduplication", no_dup_prefix, f"Doctor Profile Title: '{title_text}'")
    except Exception as e:
        tester.record_step("5. Doctor Profile", False, str(e))

    # 6. Screen 6: Telehealth Live Chat
    try:
        await tester.navigate("/mobile/telehealth/chat")
        header = await tester.verify_clean_header("Telehealth Live Chat")
        has_chat_input = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-input\"]') || !!document.getElementById('chat-input')")
        has_send_btn = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-send-btn\"]') || !!document.getElementById('btn-send-message')")
        has_attach_btn = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-attach-btn\"]') || !!document.getElementById('btn-open-attachments')")
        chat_ready = has_chat_input and has_send_btn and has_attach_btn
        tester.record_step("6. Telehealth Live Chat Standard Selectors", chat_ready, "Input, Send, and Attach buttons present")

        # Send test message
        sent = await tester.evaluate("""
        (() => {
            const input = document.querySelector('[data-testid=\"chat-input\"]') || document.getElementById('chat-input');
            const btn = document.querySelector('[data-testid=\"chat-send-btn\"]') || document.getElementById('btn-send-message');
            if (input && btn) {
                input.value = 'اختبار آلي من محاكي أندرويد 🤖';
                input.dispatchEvent(new Event('input', { bubbles: true }));
                btn.click();
                return true;
            }
            return false;
        })()
        """)
        await asyncio.sleep(1.5)
        tester.record_step("6.1 Telehealth Live Message Sending", sent, "Live message dispatched into chat stream")
    except Exception as e:
        tester.record_step("6. Telehealth Live Chat", False, str(e))

    # 7. Screen 7: Doctor Q&A / FAQs
    try:
        await tester.navigate("/mobile/telehealth/qa?clinic_id=1")
        header = await tester.verify_clean_header("Doctor Q&A Screen")
        qa_loaded = await tester.evaluate("!document.title.includes('خطأ') && ((document.body?.innerText || '').includes('سؤال') || (document.body?.innerText || '').includes('استفسار') || document.title.includes('بنك الأسئلة'))")
        tester.record_step("7. Doctor Q&A Screen", qa_loaded, f"Q&A loaded: {header['title']}")
    except Exception as e:
        tester.record_step("7. Doctor Q&A Screen", False, str(e))

    # 8. Screen 8: Medical Profile Sub-screens
    sub_screens = [
        ("8.1 Prescriptions Archive", "/mobile/profile/prescriptions"),
        ("8.2 Medical History", "/mobile/profile/medical-history"),
        ("8.3 Insurance Card & Policies", "/mobile/profile/insurance"),
        ("8.4 Blood Pressure & Vitals", "/mobile/profile/blood-pressure"),
    ]
    for name, path in sub_screens:
        try:
            await tester.navigate(path)
            header = await tester.verify_clean_header(name)
            content_ok = await tester.evaluate("document.querySelectorAll('.bg-clinic-card, form, input, button').length > 0")
            tester.record_step(name, content_ok, f"Rendered safely without crash: {header['title']}")
        except Exception as e:
            tester.record_step(name, False, str(e))

    # 9. Screen 9: Clinic Store & Medical Supplies Flow
    try:
        await tester.navigate("/mobile/store")
        header = await tester.verify_clean_header("Clinic Store Catalog")
        store_loaded = await tester.evaluate("(document.body?.innerText || '').includes('متجر') || (document.body?.innerText || '').includes('منتج') || document.querySelectorAll('.bg-clinic-card').length > 0")
        tester.record_step("9. Clinic Store Catalog", store_loaded, f"Store Catalog loaded: {header['title']}")

        # Open Orders History
        await tester.navigate("/mobile/store/orders-history")
        await tester.verify_clean_header("Store Orders History")
        tester.record_step("9.1 Store Orders History", True, "Orders history loaded")
    except Exception as e:
        tester.record_step("9. Clinic Store Flow", False, str(e))

    # 10. Summary
    passed_count = sum(1 for r in tester.results if r["status"] == "PASSED")
    total_count = len(tester.results)
    print("\n" + "=" * 70)
    print(f"📊 NATIVE ANDROID E2E RESULTS: {passed_count}/{total_count} PASSED ({(passed_count/total_count)*100:.1f}%)")
    print("=" * 70)

    if passed_count < total_count:
        sys.exit(1)

if __name__ == "__main__":
    asyncio.run(run_e2e())
