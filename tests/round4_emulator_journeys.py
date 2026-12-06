#!/usr/bin/env python3
"""Round 4 emulator acceptance journeys (S1-S6, S8) over WebView CDP.

Requires the debug APK installed and running on emulator-5554, plus the host
Dusk server on http://10.0.2.2:9516 (the APK is built with that trusted origin).
"""

import asyncio
import json
import os
import subprocess
import time
import urllib.request

import websockets

BASE_URL = os.getenv("ROUND4_ANDROID_BASE_URL", "http://10.0.2.2:9516")
CDP_ENDPOINT = os.getenv("ROUND4_CDP_ENDPOINT", "http://127.0.0.1:9223")
EVIDENCE_DIR = os.getenv(
    "ROUND4_EVIDENCE_DIR",
    os.path.join("tests", "evidence", "round4-emulator-2026-12-05"),
)
PACKAGE = os.getenv("ROUND4_ANDROID_PACKAGE", "com.mosaber.frostforestkeencom.mosaber.myclinic")
PATIENT = {"phone": "01555667788", "password": "Password123"}
DOCTOR = {"phone": "01234567890", "password": "Password123"}


def adb(*args: str, capture: bool = True) -> str:
    result = subprocess.run(["adb", "-s", "emulator-5554", *args], capture_output=capture, text=True)
    return result.stdout.strip() if capture else ""


def prepare_device() -> None:
    """Launch the debug app and expose its WebView devtools socket on :9223."""
    adb("shell", "monkey", "-p", PACKAGE, "-c", "android.intent.category.LAUNCHER", "1", capture=False)
    time.sleep(3)
    for _ in range(30):
        sockets = adb("shell", "cat", "/proc/net/unix")
        names = [line.split()[-1] for line in sockets.splitlines() if "webview_devtools_remote" in line]
        if names:
            adb("forward", "tcp:9223", f"localabstract:{names[0].lstrip('@')}", capture=False)
            return
        time.sleep(1)
    raise RuntimeError("WebView devtools socket not found; is the debug APK installed?")


class Cdp:
    def __init__(self) -> None:
        self.ws = None
        self.msg_id = 0
        self.results: list[dict] = []

    async def connect(self) -> None:
        for _ in range(30):
            try:
                data = json.loads(urllib.request.urlopen(f"{CDP_ENDPOINT}/json", timeout=5).read().decode())
                pages = [p for p in data if p.get("type") == "page"]
                if pages:
                    self.ws = await websockets.connect(pages[0]["webSocketDebuggerUrl"], max_size=20_000_000)
                    return
            except Exception:
                pass
            await asyncio.sleep(1)
        raise RuntimeError("WebView CDP endpoint did not become available")

    async def send(self, method: str, params: dict | None = None) -> dict:
        last_error = None
        for _ in range(3):
            try:
                if self.ws is None or self.ws.closed:
                    await self.connect()
                self.msg_id += 1
                await self.ws.send(json.dumps({"id": self.msg_id, "method": method, "params": params or {}}))
                while True:
                    response = json.loads(await asyncio.wait_for(self.ws.recv(), timeout=30))
                    if response.get("id") == self.msg_id:
                        return response.get("result", {})
            except Exception as error:  # navigation can replace the page target
                last_error = error
                await asyncio.sleep(1)
        raise RuntimeError(f"CDP command failed after retries: {last_error}")

    async def eval(self, expression: str):
        result = await self.send(
            "Runtime.evaluate",
            {"expression": expression, "returnByValue": True, "awaitPromise": True},
        )
        if "exceptionDetails" in result:
            raise RuntimeError(json.dumps(result["exceptionDetails"])[:500])
        return result.get("result", {}).get("value")

    async def navigate(self, path: str) -> None:
        await self.send("Page.navigate", {"url": f"{BASE_URL}{path}"})
        await asyncio.sleep(1.5)
        for _ in range(30):
            if await self.eval("document.readyState") == "complete":
                return
            await asyncio.sleep(0.5)

    async def wait_for(self, script: str, timeout: int = 25) -> bool:
        deadline = time.time() + timeout
        while time.time() < deadline:
            try:
                if await self.eval(script):
                    return True
            except Exception:
                pass
            await asyncio.sleep(0.5)
        return False

    def record(self, scenario: str, passed: bool, detail: str) -> None:
        self.results.append({"scenario": scenario, "status": "pass" if passed else "fail", "detail": detail})
        print(f"[{'PASS' if passed else 'FAIL'}] {scenario}: {detail}")

    def screenshot(self, name: str) -> None:
        os.makedirs(EVIDENCE_DIR, exist_ok=True)
        path = os.path.join(EVIDENCE_DIR, f"round4-emulator-{name}.png")
        with open(path, "wb") as handle:
            subprocess.run(
                ["adb", "-s", "emulator-5554", "exec-out", "screencap", "-p"],
                stdout=handle,
                check=True,
            )
        print(f"  screenshot -> {path}")


async def login(cdp: Cdp, role: str, account: dict, clinic_id: int = 1) -> bool:
    await cdp.wait_for("typeof localStorage === 'object'", 15)
    await cdp.eval("try { localStorage.clear(); sessionStorage.clear(); } catch (e) {}")
    await cdp.navigate(f"/mobile/login?role={role}&clinic_id={clinic_id}")
    if not await cdp.wait_for("!!document.getElementById('login-form')"):
        print("  login form missing:", await cdp.eval("location.href"))
        return False
    if not await cdp.wait_for("document.getElementById('login-form')?.dataset.loginBound === 'true'", 60):
        print("  login never bound:", await cdp.eval("location.href"))
        return False
    await asyncio.sleep(0.5)
    await cdp.eval("document.getElementById('app-update-modal')?.remove();")
    await cdp.eval(
        "(() => {"
        f"const p=document.getElementById('login-phone-input'); p.value={json.dumps(account['phone'])}; p.dispatchEvent(new Event('input',{{bubbles:true}}));"
        f"const s=document.getElementById('login-password-input'); s.value={json.dumps(account['password'])}; s.dispatchEvent(new Event('input',{{bubbles:true}}));"
        "document.getElementById('login-submit-btn').click(); return true; })()"
    )
    if role == "doctor":
        return await cdp.wait_for("location.pathname === '/mobile/doctor-admin/dashboard'", 30)

    if not await cdp.wait_for("location.pathname === '/mobile/active-doctor'", 30):
        print("  login debug url:", await cdp.eval("location.href"))
        print("  login debug text:", str(await cdp.eval("document.body.innerText.slice(0,160)"))[:160])
        return False
    if not await cdp.wait_for("!!document.getElementById('active-enter-clinic-btn')", 30):
        print("  active-doctor button missing:", await cdp.eval("location.href"))
        return False
    await cdp.eval("document.getElementById('app-update-modal')?.remove();")
    await cdp.eval("const b=document.getElementById('active-enter-clinic-btn'); if(b) window.location.href=b.href;")
    if not await cdp.wait_for("location.pathname === '/mobile/home'", 30):
        print("  home navigation failed:", await cdp.eval("location.href"))
        return False
    return True


async def run() -> int:
    prepare_device()
    cdp = Cdp()
    await cdp.connect()

    # Start every run as a guest: clear cookies + web storage for the origin.
    await cdp.send("Network.clearBrowserCookies")
    await cdp.send("Storage.clearDataForOrigin", {"origin": BASE_URL, "storageTypes": "all"})
    await cdp.navigate("/mobile/onboarding")

    # Ensure the app process and CDP are reachable.
    await cdp.navigate("/mobile/onboarding")

    # S1 - onboarding Arabic/RTL
    ok = await cdp.wait_for("!!document.getElementById('onboarding-page-root')")
    rtl = await cdp.eval("document.documentElement.dir === 'rtl' && document.documentElement.lang.startsWith('ar')")
    cdp.record("S1 onboarding Arabic/RTL", bool(ok and rtl), f"root={ok} rtl_lang={rtl}")
    cdp.screenshot("s1-onboarding")

    # S2 - patient login
    logged = await login(cdp, "patient", PATIENT)
    cdp.record("S2 patient login", logged, "redirected to /mobile/home")
    cdp.screenshot("s2-home")

    if logged:
        # S8 - cross-clinic IDOR using the patient bearer token
        token = await cdp.eval("localStorage.getItem('myclinic_auth_token') || ''")
        own_js = (
            "(() => { const x=new XMLHttpRequest(); x.open('GET','/api/v1/appointments/10',false);"
            "x.setRequestHeader('Accept','application/json');"
            "x.setRequestHeader('Authorization','Bearer '+"
            + json.dumps(token)
            + "); x.send(); return x.status; })()"
        )
        foreign_js = (
            "(() => { const x=new XMLHttpRequest(); x.open('GET','/api/v1/appointments/13',false);"
            "x.setRequestHeader('Accept','application/json');"
            "x.setRequestHeader('Authorization','Bearer '+"
            + json.dumps(token)
            + "); x.send(); return x.status; })()"
        )
        own = await cdp.eval(own_js)
        foreign = await cdp.eval(foreign_js)
        cdp.record("S8 cross-clinic IDOR", own == 200 and foreign in (403, 404), f"own={own} foreign={foreign}")

        # S3 - booking wizard through review
        await cdp.navigate("/mobile/booking?clinic_id=1")
        has_wizard = await cdp.wait_for("!!document.getElementById('booking-wizard-wrapper')")
        if has_wizard:
            await cdp.eval("document.getElementById('app-update-modal')?.remove();")
            has_step1 = await cdp.eval("document.getElementById('booking-wizard-wrapper')?.dataset.hasStep1 === 'true'")
            if has_step1:
                await cdp.eval("document.querySelector('.booking-branch-card')?.click(); document.querySelector('.booking-service-card')?.click(); document.getElementById('confirm-booking-btn')?.click();")
                await asyncio.sleep(0.6)
            await cdp.eval("const c=[...document.querySelectorAll('.booking-date-chip:not([disabled])')]; (c[1]||c[0])?.click();")
            await cdp.wait_for("!!document.querySelector('.booking-slot-btn:not([disabled])')", 20)
            await cdp.eval("document.querySelector('.booking-slot-btn:not([disabled])')?.click();")
            await cdp.eval("document.getElementById('booking-patient-name').value='مريض اختبار القبول'; document.getElementById('booking-patient-phone').value='01555667788';")
            await cdp.eval("document.getElementById('app-update-modal')?.remove(); document.getElementById('confirm-booking-btn')?.click();")
            review = await cdp.wait_for("!document.getElementById('step-view-3')?.classList.contains('hidden')", 15)
            cdp.record("S3 booking wizard", review, "reached review step")
            cdp.screenshot("s3-booking-review")
        else:
            cdp.record("S3 booking wizard", False, "wizard did not load")

        # S4 - payment screen for the pending invoice
        await cdp.navigate("/mobile/booking/payment?appointment_id=10")
        payment = await cdp.wait_for("!!document.getElementById('payment-methods-group') && !!document.getElementById('submit-payment-btn')", 20)
        cdp.record("S4 payment screen", payment, "payment methods + submit button present")
        cdp.screenshot("s4-payment")

        # S5 - chat + pre-call
        await cdp.navigate("/mobile/telehealth/chat")
        chat = await cdp.wait_for("!!document.getElementById('chat-screen-root') && !!document.getElementById('chat-messages-stream')", 20)
        await cdp.navigate("/mobile/telehealth/pre-call-check")
        precall = await cdp.wait_for("!!document.getElementById('pre-call-root')", 20)
        cdp.record("S5 chat + pre-call", bool(chat and precall), f"chat={chat} pre_call={precall}")
        cdp.screenshot("s5-chat")

    # S6 - doctor dashboard
    doctor = await login(cdp, "doctor", DOCTOR)
    if doctor:
        await cdp.navigate("/mobile/doctor-admin/patients")
        patients = await cdp.wait_for("!!document.getElementById('patients-directory-container')", 20)
        doctor = doctor and patients
    cdp.record("S6 doctor admin hub", doctor, "dashboard + patient directory")
    cdp.screenshot("s6-doctor")

    os.makedirs("tests/evidence", exist_ok=True)
    with open(os.path.join("tests", "evidence", "round4-emulator-results.json"), "w", encoding="utf-8") as handle:
        json.dump({"base_url": BASE_URL, "results": cdp.results}, handle, ensure_ascii=False, indent=2)

    return 0 if all(item["status"] == "pass" for item in cdp.results) else 1


if __name__ == "__main__":
    raise SystemExit(asyncio.run(run()))
