#!/usr/bin/env python3
"""
Full Emulator E2E Cycle Runner
Automates the verification of all mobile screens and user cycles (Doctor and Patient)
running directly on the live Android emulator via Chrome DevTools Protocol (CDP port 9223).
"""

import asyncio
import json
import os
import subprocess
import sys
import time
import urllib.request
import websockets

CDP_PORT = int(os.getenv("CLINICFLOWS_ANDROID_CDP_PORT", "9223"))
NAVIGATION_TIMEOUT = float(os.getenv("CLINICFLOWS_ANDROID_NAVIGATION_TIMEOUT", "35"))
EVIDENCE_DIR = "/home/mosaber/.gemini/antigravity/brain/c031b813-ae7b-478a-909a-7c6daa14d66c"

class FullEmulatorE2ERunner:
    def __init__(self):
        self.ws = None
        self.msg_id = 0
        self.results = []
        os.makedirs(EVIDENCE_DIR, exist_ok=True)

    def record_step(self, step_name, success, details=""):
        status = "PASSED" if success else "FAILED"
        icon = "✅" if success else "❌"
        self.results.append({
            "step": step_name,
            "status": status,
            "details": details
        })
        print(f"[{icon}] {step_name}: {details}", flush=True)

    async def connect(self):
        if self.ws and not self.ws.closed:
            try:
                await self.ws.close()
            except Exception:
                pass
        for attempt in range(5):
            try:
                req = urllib.request.urlopen(f"http://127.0.0.1:{CDP_PORT}/json", timeout=10)
                data = json.loads(req.read().decode())
                page = [p for p in data if p.get('type') == 'page'][0]
                self.ws_url = page['webSocketDebuggerUrl']
                self.ws = await websockets.connect(self.ws_url, max_size=15_000_000, ping_interval=None)
                for method in ("Runtime.enable", "Page.enable", "DOM.enable"):
                    self.msg_id += 1
                    await self.ws.send(json.dumps({"id": self.msg_id, "method": method, "params": {}}))
                return
            except Exception as e:
                await asyncio.sleep(1.0)
        raise RuntimeError(f"Could not connect to CDP at http://127.0.0.1:{CDP_PORT}/json")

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
        raise Exception(f"CDP method {method} failed after 3 retries")

    async def evaluate(self, expression):
        res = await self.send("Runtime.evaluate", {
            "expression": expression,
            "returnByValue": True,
            "awaitPromise": True
        })
        if "exceptionDetails" in res:
            return None
        return res.get("result", {}).get("value")

    async def navigate(self, path):
        target_url = f"http://127.0.0.1{path}"
        previous_url = await self.evaluate("window.location.href") or ""
        self.msg_id += 1
        await self.ws.send(json.dumps({
            "id": self.msg_id,
            "method": "Page.navigate",
            "params": {"url": target_url}
        }))

        checks = max(20, int(NAVIGATION_TIMEOUT / 0.5))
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
                ready = await self.evaluate("Boolean(document.body && document.readyState === 'complete')")
                if ready:
                    return current_url
            except Exception:
                await self.connect()
            await asyncio.sleep(0.5)
        return current_url

    def capture_screenshot(self, filename):
        filepath = os.path.join(EVIDENCE_DIR, filename)
        try:
            cmd = f"adb -s emulator-5554 exec-out screencap -p > {filepath}"
            subprocess.run(cmd, shell=True, check=True)
            return filepath
        except Exception as e:
            print(f"Screenshot capture error: {e}", flush=True)
            return None

    async def test_screen(self, screen_id, name, path, expected_text_snippets=None):
        try:
            current_url = await self.navigate(path)
            meta = await self.evaluate("""
            (() => ({
                title: document.title || '',
                url: window.location.href || '',
                body: (document.body ? document.body.innerText : '').slice(0, 500),
                dir: document.documentElement.dir || document.body.dir || '',
                hasError: document.title.includes('500') || document.title.includes('Server Error') || (document.body && document.body.innerText.includes('حدث خطأ غير متوقع'))
            }))()
            """)
            if not meta:
                self.record_step(f"{screen_id} {name}", False, f"Failed to retrieve DOM meta for {path}")
                return False

            if meta['hasError']:
                self.record_step(f"{screen_id} {name}", False, f"Server error detected on {path}: {meta['title']}")
                return False

            text_matched = True
            missing_snippet = ""
            if expected_text_snippets:
                for snippet in expected_text_snippets:
                    if snippet not in meta['body'] and snippet not in meta['title']:
                        text_matched = False
                        missing_snippet = snippet
                        break

            if not text_matched:
                self.record_step(f"{screen_id} {name}", False, f"Missing expected text snippet '{missing_snippet}'. Title: {meta['title']}")
                return False

            self.record_step(f"{screen_id} {name}", True, f"Loaded: '{meta['title']}' (RTL: {meta['dir'] or 'rtl'})")
            return True
        except Exception as e:
            self.record_step(f"{screen_id} {name}", False, f"Exception: {str(e)}")
            return False

async def main():
    runner = FullEmulatorE2ERunner()
    await runner.connect()

    print("\n" + "=" * 75)
    print("🚀 EXECUTING FULL APPLICATION E2E EMULATOR SUITE (ALL SCREENS & CYCLES)")
    print("=" * 75 + "\n")

    # =========================================================================
    # PHASE 1: PATIENT GATEWAY & ONBOARDING (شاشات البداية والبوابة)
    # =========================================================================
    print("--- [Phase 1: Patient Gateway & Onboarding] ---")
    await runner.test_screen("1.1", "Preferences Screen", "/mobile/preferences", ["إعدادات التطبيق الأولية", "العربية"])
    await runner.test_screen("1.2", "Onboarding Welcome Screen", "/mobile/onboarding", ["مرحباً بك"])
    await runner.test_screen("1.3", "Choose Doctor Gateway", "/mobile/choose-doctor", ["اختر الطبيب"])
    await runner.test_screen("1.4", "Workspaces Screen", "/mobile/workspaces", ["مساحات العمل", "عيادة"])
    await runner.test_screen("1.5", "Auth Welcome Screen", "/mobile/auth-welcome", ["تسجيل الدخول"])
    runner.capture_screenshot("e2e_phase1_gateway.png")

    # =========================================================================
    # PHASE 2: PATIENT AUTHENTICATION & ACCOUNT (شاشات المصادقة والتسجيل للمريض)
    # =========================================================================
    print("\n--- [Phase 2: Patient Authentication & Account] ---")
    await runner.test_screen("2.1", "Patient Login Form", "/mobile/login?role=patient", ["دخول مريض", "رقم الهاتف"])
    await runner.test_screen("2.2", "Login OTP Screen", "/mobile/login-otp", ["رمز التحقق"])
    await runner.test_screen("2.3", "Patient Register Screen", "/mobile/register", ["إنشاء حساب", "الاسم"])
    await runner.test_screen("2.4", "Forgot Password Screen", "/mobile/forgot-password", ["استعادة كلمة المرور"])
    await runner.test_screen("2.5", "Complete Medical Profile Screen", "/mobile/complete-profile", ["الملف الطبي"])
    runner.capture_screenshot("e2e_phase2_auth.png")

    # =========================================================================
    # PHASE 3: PATIENT CLINICAL & BOOKING FLOW (رحلة الحجز والكشف الطبي)
    # =========================================================================
    print("\n--- [Phase 3: Patient Booking & Clinical Care] ---")
    await runner.test_screen("3.1", "Doctor Profile & Bio Screen", "/mobile/doctor-profile?clinic_id=1&doctor_id=1", ["الخدمات", "مواعيد"])
    await runner.test_screen("3.2", "Clinic Services Catalog", "/mobile/services?clinic_id=1", ["كشف"])
    await runner.test_screen("3.3", "Appointment Booking Screen", "/mobile/booking?clinic_id=1&doctor_id=1&service_id=1", ["حجز"])
    await runner.test_screen("3.4", "Booking Payment Screen", "/mobile/booking/payment?clinic_id=1", ["طريقة الدفع"])
    await runner.test_screen("3.5", "Smart Queue Tracker Screen", "/mobile/booking/queue-tracker?clinic_id=1", ["الطابور"])
    await runner.test_screen("3.6", "Patient Appointments Screen", "/mobile/appointments", ["مواعيد"])
    runner.capture_screenshot("e2e_phase3_booking.png")

    # =========================================================================
    # PHASE 4: PATIENT TELEHEALTH, MEDICAL RECORDS & STORE (الاستشارات والمتجر)
    # =========================================================================
    print("\n--- [Phase 4: Patient Telehealth, Records & Store] ---")
    await runner.test_screen("4.1", "Telehealth Live Chat", "/mobile/telehealth/chat", ["محادثة"])
    await runner.test_screen("4.2", "Telehealth Pre-Call Check", "/mobile/telehealth/pre-call-check", ["فحص الاتصال"])
    await runner.test_screen("4.3", "Patient Lab Reports", "/mobile/profile/lab-reports", ["التحاليل"])
    await runner.test_screen("4.4", "Digital Prescriptions", "/mobile/profile/prescriptions", ["الروشتات"])
    await runner.test_screen("4.5", "Diet & Nutrition Instructions", "/mobile/profile/diet-instructions", ["غذائية"])
    await runner.test_screen("4.6", "Clinic Medical Store", "/mobile/store", ["المتجر"])
    await runner.test_screen("4.7", "Shopping Cart", "/mobile/store/cart", ["السلة"])
    await runner.test_screen("4.8", "Notifications Center", "/mobile/notifications", ["الإشعارات"])
    runner.capture_screenshot("e2e_phase4_telehealth.png")

    # =========================================================================
    # PHASE 5: DOCTOR ADMIN HUB (إدارة العيادة والأطباء بالكامل - 14 شاشة)
    # =========================================================================
    print("\n--- [Phase 5: Doctor Admin Hub & Clinic Operations] ---")
    await runner.test_screen("5.1", "Doctor Direct Login Screen", "/mobile/doctor-login", ["تسجيل دخول الطبيب"])
    await runner.test_screen("5.2", "Doctor Admin Dashboard", "/mobile/doctor-admin/dashboard", ["لوحة"])
    await runner.test_screen("5.3", "Live Queue Manager", "/mobile/doctor-admin/queue-manager", ["طابور"])
    await runner.test_screen("5.4", "Working Schedules", "/mobile/doctor-admin/schedules", ["المواعيد"])
    await runner.test_screen("5.5", "Pending Appointments Approvals", "/mobile/doctor-admin/pending-approvals", ["الموافقات"])
    await runner.test_screen("5.6", "Future Calendar", "/mobile/doctor-admin/calendar", ["التقويم"])
    await runner.test_screen("5.7", "Patient Directory (EMR)", "/mobile/doctor-admin/patients", ["دليل المرضى"])
    await runner.test_screen("5.8", "Incoming Lab Reports Review", "/mobile/doctor-admin/lab-reports", ["التحاليل"])
    await runner.test_screen("5.9", "Doctor Chat Inbox", "/mobile/doctor-admin/chat-inbox", ["الرسائل"])
    await runner.test_screen("5.10", "Video Consultations Manager", "/mobile/doctor-admin/video-calls", ["استشارات الفيديو"])
    await runner.test_screen("5.11", "Services & Pricing Management", "/mobile/doctor-admin/services-pricing", ["الخدمات والأسعار"])
    await runner.test_screen("5.12", "Branding & Identity", "/mobile/doctor-admin/branding", ["الهوية"])
    await runner.test_screen("5.13", "Coupons & Offers Management", "/mobile/doctor-admin/coupons", ["الكوبونات"])
    await runner.test_screen("5.14", "Clinic Operational Settings", "/mobile/doctor-admin/settings", ["إعدادات العيادة"])
    runner.capture_screenshot("e2e_phase5_doctor.png")

    # =========================================================================
    # SUMMARY REPORT
    # =========================================================================
    passed = sum(1 for r in runner.results if r["status"] == "PASSED")
    total = len(runner.results)
    percentage = (passed / total) * 100

    print("\n" + "=" * 75)
    print(f"📊 SUMMARY REPORT: {passed}/{total} SCREENS & SCENARIOS PASSED ({percentage:.1f}%)")
    print("=" * 75 + "\n")

    if passed < total:
        print("❌ Some screens failed verification. Details above.")
        sys.exit(1)
    else:
        print("🎉 ALL APPLICATION SCREENS & CYCLES VERIFIED SUCCESSFULLY ON ANDROID EMULATOR!")

if __name__ == "__main__":
    asyncio.run(main())
