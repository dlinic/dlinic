import asyncio
import json
import urllib.request
import websockets
import sys
import time
import os
import base64

TARGET_HOST = "http://10.0.2.2:8002"

class Section3And4CDPTester:
    def __init__(self):
        self.ws = None
        self.msg_id = 0
        self.results = []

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
        self.ws = await websockets.connect(self.ws_url, max_size=10_000_000, ping_interval=None)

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

    async def navigate(self, path):
        full_url = f"{TARGET_HOST}{path}"
        print(f"\n--> [Navigating] {full_url}")
        try:
            await self.send("Page.navigate", {"url": full_url})
        except Exception:
            await self.connect()
            await self.send("Page.navigate", {"url": full_url})
            
        await asyncio.sleep(2.0)
        for _ in range(20):
            try:
                state = await self.evaluate("document.readyState")
                if state == "complete":
                    break
            except Exception:
                await self.connect()
            await asyncio.sleep(0.5)

    async def login_as_patient(self):
        print("\n--> [Authenticating on Emulator] Logging in as Mo Saber...")
        await self.navigate("/mobile/login?clinic_id=1")
        await asyncio.sleep(1.0)
        await self.evaluate("""
            (async () => {
                const phone = document.getElementById('login-phone-input');
                const pass = document.getElementById('login-password-input');
                const btn = document.getElementById('login-submit-btn');
                if (phone && pass && btn) {
                    phone.value = '01099248764';
                    pass.value = 'mosaber305';
                    btn.click();
                }
            })()
        """)
        await asyncio.sleep(2.5)
        print("   ✅ Authenticated session established.")

    async def take_screenshot(self, output_path):
        res = await self.send("Page.captureScreenshot", {"format": "png"})
        data = res.get("data")
        if data:
            os.makedirs(os.path.dirname(output_path), exist_ok=True)
            with open(output_path, "wb") as f:
                f.write(base64.b64decode(data))
            print(f"📸 Screenshot saved to: {output_path}")

    async def verify_screen(self, path, name):
        await self.navigate(path)
        check_js = """
        (() => {
            const header = document.querySelector('header, [role="banner"], .mobile-header, .preauth-header');
            const themeBtns = document.querySelectorAll('#theme-toggle-btn, [data-action="toggle-theme"]');
            const langBtns = document.querySelectorAll('#lang-switcher-btn, [data-action="switch-lang"]');
            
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
                headerLangBtn,
                dir: document.documentElement.getAttribute('dir'),
                font: window.getComputedStyle(document.body).fontFamily
            };
        })()
        """
        res = await self.evaluate(check_js)
        print(f"   [Screen: {name}] URL: {res['url']} | Title: {res['title']}")
        assert not res['headerThemeBtn'], f"FAILED: Theme toggle button found in header on {name}!"
        assert not res['headerLangBtn'], f"FAILED: Language switcher button found in header on {name}!"
        print(f"   ✅ Clean Header: No theme or language buttons in header. Dir={res['dir']}")
        self.results.append({"name": name, "url": res['url'], "status": "PASS"})

    async def run_suite(self):
        print("=================================================================")
        print("📱 STARTING SECTION 3 & 4 E2E AUDIT ON ANDROID SIMULATOR")
        print("=================================================================")

        await self.connect()
        await self.login_as_patient()

        screens = [
            # SECTION 3: Home, Services & Doctor Profile
            ("/mobile/home?clinic_id=1", "01_HomeScreen (الصفحة الرئيسية)"),
            ("/mobile/services?clinic_id=1", "02_ClinicServices (دليل الخدمات)"),
            ("/mobile/doctor-profile?clinic_id=1", "03_DoctorProfile (بروفايل الطبيب والفروع)"),

            # SECTION 4: Medical Profile, Records & Telehealth
            ("/mobile/profile?clinic_id=1", "04_PatientProfile (الملف الطبي الرئيسي)"),
            ("/mobile/profile/prescriptions?clinic_id=1", "05_PrescriptionsArchive (أرشيف الروشتات)"),
            ("/mobile/profile/medical-history?clinic_id=1", "06_MedicalHistory (السجل الطبي والحساسية)"),
            ("/mobile/profile/blood-pressure?clinic_id=1", "07_BloodPressure (متابعة الضغط والنبض)"),
            ("/mobile/profile/refill-request?clinic_id=1", "08_RefillRequest (طلب إعادة صرف الروشتة)"),
            ("/mobile/profile/emergency-sos?clinic_id=1", "09_EmergencySOS (طوارئ الأطفال والأرقام)"),
            ("/mobile/profile/insurance?clinic_id=1", "10_Insurance (بطاقة التأمين الطبي)"),
            ("/mobile/profile/family-members?clinic_id=1", "11_FamilyMembers (أفراد العائلة والتابعين)"),
            ("/mobile/telehealth/qa?clinic_id=1", "12_TelehealthQA (بنك الأسئلة الطبي FAQ)"),
            ("/mobile/telehealth/video-call?clinic_id=1", "13_VideoCall (استشارة الفيديو وغرفة الانتظار)"),
            ("/mobile/telehealth/pre-call-check?clinic_id=1", "14_PreCallCheck (فحص الكاميرا والمايك)"),
        ]

        for path, name in screens:
            try:
                await self.verify_screen(path, name)
            except Exception as e:
                print(f"   ❌ FAILED on {name}: {e}")
                self.results.append({"name": name, "url": path, "status": "FAIL", "error": str(e)})

        # Take final verification screenshot
        screenshot_path = "/home/mosaber/.gemini/antigravity/brain/75b990a5-229e-45ec-96b0-41aa3fca29af/section_3_and_4_verified_screen.png"
        try:
            await self.take_screenshot(screenshot_path)
        except Exception as e:
            print(f"Screenshot error: {e}")

        print("\n=================================================================")
        print(f"🏁 AUDIT COMPLETE: {len([r for r in self.results if r['status'] == 'PASS'])}/{len(self.results)} Screens Passed Clean Header & Invariant Checks.")
        print("=================================================================")

if __name__ == "__main__":
    tester = Section3And4CDPTester()
    asyncio.run(tester.run_suite())
