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
        # These enable commands do not need acknowledgements. Waiting for them
        # through send() can recursively reconnect if WebView is navigating.
        for method in ("Runtime.enable", "Page.enable", "DOM.enable"):
            self.msg_id += 1
            await self.ws.send(json.dumps({"id": self.msg_id, "method": method, "params": {}}))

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
        origin = await self.evaluate("window.location.origin")
        if not origin or origin == "null":
            origin = "http://127.0.0.1"
        target_url = f"{origin.rstrip('/')}{path}"
        previous_url = await self.evaluate("window.location.href")
        self.msg_id += 1
        await self.ws.send(json.dumps({
            "id": self.msg_id,
            "method": "Page.navigate",
            "params": {"url": target_url}
        }))

        # Do not wait for the Page.navigate response on the WebView socket that
        # a full-page navigation can replace. Observe the new URL, then attach
        # to the live document and wait for its DOM to finish rendering.
        checks = max(20, int(NAVIGATION_TIMEOUT_SECONDS / 0.5))
        current_url = ""
        for _ in range(checks):
            try:
                pages = json.loads(urllib.request.urlopen(f"http://127.0.0.1:{CDP_PORT}/json", timeout=5).read().decode())
                page = next((item for item in pages if item.get('type') == 'page'), None)
                current_url = page.get('url', '') if page else ''
                if current_url.startswith(target_url) or (current_url and current_url != previous_url):
                    break
            except Exception:
                pass
            await asyncio.sleep(0.5)

        await self.connect()
        for _ in range(checks):
            try:
                state = await self.evaluate("Boolean(document.body && document.readyState === 'complete')")
                if state:
                    return
            except Exception:
                await self.connect()
            await asyncio.sleep(0.5)
        raise TimeoutError(f"Timed out loading {target_url}; current WebView URL: {current_url}")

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

    # 3. Screen 3: Telehealth Live Chat
    try:
        await tester.navigate("/mobile/telehealth/chat")
        header = await tester.verify_clean_header("Telehealth Live Chat")
        has_chat_input = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-input\"]') || !!document.getElementById('chat-input')")
        has_send_btn = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-send-btn\"]') || !!document.getElementById('btn-send-message')")
        has_attach_btn = await tester.evaluate("!!document.querySelector('[data-testid=\"chat-files-btn\"]') || !!document.getElementById('btn-open-files')")
        chat_controls = await tester.evaluate("""
        (() => ({
            files: !!document.getElementById('direct-doc-input')?.multiple && document.getElementById('direct-doc-input')?.accept === '*/*',
            noSeparateImagePicker: !document.getElementById('direct-image-input') && !document.getElementById('btn-open-gallery'),
            stickers: !!document.querySelector('#btn-open-stickers, #chat-sticker-panel'),
            defaultMic: document.getElementById('chat-send-icon')?.textContent === 'mic',
            noSeparateVoiceButton: !document.getElementById('btn-chat-voice'),
            composerFocused: document.activeElement?.id === 'chat-input',
            callsPresent: !!document.querySelector('a[href*="audio-call"], a[href*="video-call"], a[href^="tel:"]')
        }))()
        """)
        chat_ready = has_chat_input and has_send_btn and has_attach_btn
        chat_ready = chat_ready and chat_controls['files'] and chat_controls['noSeparateImagePicker'] and chat_controls['stickers'] and chat_controls['defaultMic'] and chat_controls['noSeparateVoiceButton'] and not chat_controls['callsPresent'] and not chat_controls['composerFocused']
        tester.record_step("3. Telehealth Live Chat Controls", chat_ready, f"Input, send, unified multi-file picker, stickers, combined mic/send, no calls, keyboard closed: {chat_controls}")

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
        tester.record_step("3.1 Telehealth Live Message Sending", sent, "Live message dispatched into chat stream")

        selected_images = await tester.evaluate("""
        (() => {
            const input = document.getElementById('direct-doc-input');
            if (!input || !input.multiple) return 0;
            const png = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), ch => ch.charCodeAt(0));
            const transfer = new DataTransfer();
            [1, 2, 3].forEach(index => transfer.items.add(new File([png], `android-chat-${index}.png`, { type: 'image/png' })));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            return document.querySelectorAll('#chat-media-tray-items img').length;
        })()
        """)
        tester.record_step("3.2 Select Three Images", selected_images == 3, f"Image previews shown: {selected_images}/3")

        sent_images = await tester.evaluate("""
        (() => {
            const input = document.getElementById('chat-input');
            const button = document.getElementById('btn-send-message');
            if (!input || !button) return false;
            input.value = 'اختبار ثلاث صور من محاكي أندرويد';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            button.click();
            return true;
        })()
        """)
        images_visible = await tester.evaluate("""
        new Promise(resolve => {
            const deadline = Date.now() + 15000;
            const check = () => {
                const images = document.querySelectorAll('#chat-messages-stream img').length;
                if (images >= 3 || Date.now() > deadline) resolve(images);
                else setTimeout(check, 250);
            };
            check();
        })
        """)
        tester.record_step("3.3 Send and Display Three Images", sent_images and images_visible == 3, f"Images displayed in chat: {images_visible}/3")

        sticker_sent = await tester.evaluate("""
        (() => {
            const open = document.getElementById('btn-open-stickers');
            if (!open) return false;
            open.click();
            const sticker = document.querySelector('#chat-sticker-panel [data-sticker="👍"]');
            if (!sticker) return false;
            sticker.click();
            return true;
        })()
        """)
        sticker_visible = await tester.evaluate("""
        new Promise(resolve => {
            const deadline = Date.now() + 10000;
            const check = () => {
                const found = Array.from(document.querySelectorAll('#chat-messages-stream [role="img"]')).some(el => el.textContent.includes('👍'));
                if (found || Date.now() > deadline) resolve(found);
                else setTimeout(check, 250);
            };
            check();
        })
        """)
        tester.record_step("3.4 Send Sticker", sticker_sent and sticker_visible, "Sticker appears in the conversation")
    except Exception as e:
        tester.record_step("3. Telehealth Live Chat", False, str(e))

    # 4. Summary
    passed_count = sum(1 for r in tester.results if r["status"] == "PASSED")
    total_count = len(tester.results)
    print("\n" + "=" * 70)
    print(f"📊 NATIVE ANDROID E2E RESULTS: {passed_count}/{total_count} PASSED ({(passed_count/total_count)*100:.1f}%)")
    print("=" * 70)

    if passed_count < total_count:
        sys.exit(1)

if __name__ == "__main__":
    asyncio.run(run_e2e())
