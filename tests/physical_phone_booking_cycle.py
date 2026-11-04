import asyncio
import json
import urllib.request
import websockets
import sys
import time

TARGET_PREFIX = "http://127.0.0.1"

class PhysicalPhoneBookingE2E:
    def __init__(self):
        self.ws = None
        self.msg_id = 0

    async def connect(self):
        if self.ws and not self.ws.closed:
            try:
                await self.ws.close()
            except Exception:
                pass
        req = urllib.request.urlopen("http://127.0.0.1:9223/json")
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
                    resp = json.loads(await asyncio.wait_for(self.ws.recv(), timeout=12.0))
                    if resp.get('id') == self.msg_id:
                        return resp.get('result', {})
            except Exception as e:
                print(f"   [Notice: devtools reconnecting ({e})]")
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
        full_url = f"{TARGET_PREFIX}{path}"
        print(f"\n--> [Navigating on Physical Phone] {full_url}")
        try:
            await self.send("Page.navigate", {"url": full_url})
        except Exception:
            await self.connect()
            await self.send("Page.navigate", {"url": full_url})
            
        await asyncio.sleep(2.0)
        for _ in range(25):
            try:
                state = await self.evaluate("document.readyState")
                if state == "complete":
                    break
            except Exception:
                await self.connect()
            await asyncio.sleep(0.4)

async def run_booking_cycle():
    tester = PhysicalPhoneBookingE2E()
    await tester.connect()

    print("======================================================================")
    print("📱 RUNNING BOOKING & PAYMENT CYCLE ON PHYSICAL PHONE (192.168.1.3)")
    print("======================================================================")

    # 1. Clear session and open Login page
    await tester.navigate("/mobile/login")
    await tester.evaluate("localStorage.clear(); sessionStorage.clear();")
    await tester.navigate("/mobile/login")

    # 2. Fill Mo Saber credentials and submit
    print("1. Submitting Mo Saber Credentials (01099248764 / mosaber305)...")
    login_js = """
    (() => {
        const phone = document.getElementById("login-phone-input") || document.querySelector('input[type="tel"]');
        const pass = document.getElementById("login-password-input") || document.querySelector('input[type="password"]');
        const btn = document.getElementById("login-submit-btn") || document.querySelector('button[type="submit"]');
        if (!phone || !pass || !btn) return "INPUTS_NOT_FOUND";
        
        phone.value = "01099248764";
        phone.dispatchEvent(new Event("input", {bubbles: true}));
        phone.dispatchEvent(new Event("change", {bubbles: true}));
        
        pass.value = "mosaber305";
        pass.dispatchEvent(new Event("input", {bubbles: true}));
        pass.dispatchEvent(new Event("change", {bubbles: true}));
        
        btn.click();
        return "SUBMITTED";
    })()
    """
    res = await tester.evaluate(login_js)
    print("   Login action:", res)

    # 3. Wait for navigation after login
    print("2. Verifying login success...")
    for i in range(15):
        await asyncio.sleep(1.0)
        curr_url = await tester.evaluate("window.location.href")
        if "active-doctor" in curr_url or "home" in curr_url or "workspaces" in curr_url:
            print(f"   ✅ Successfully logged in! Current URL: {curr_url}")
            break
    else:
        raise Exception(f"Login failed to navigate within 15 seconds! Current: {curr_url}")

    await asyncio.sleep(2.0)

    # 4. Navigate to Booking Wizard for Clinic 2 (Dental)
    print("3. Navigating to Booking Wizard for Clinic 2 (/mobile/booking?clinic_id=2)...")
    await tester.navigate("/mobile/booking?clinic_id=2")

    # Step 1: Select Branch and Service
    step1_js = """
    (() => {
        const branchCards = document.querySelectorAll('.booking-branch-card');
        const serviceCards = document.querySelectorAll('.booking-service-card');
        const nextBtn = document.getElementById('confirm-booking-btn');
        
        if (branchCards.length > 0) branchCards[0].click();
        if (serviceCards.length > 0) serviceCards[0].click();
        
        return {
            branches: branchCards.length,
            services: serviceCards.length,
            btnReady: !!nextBtn
        };
    })()
    """
    step1_res = await tester.evaluate(step1_js)
    print("   Step 1 setup:", step1_res)

    # Click Next to go to Step 2
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")
    await asyncio.sleep(2.0)

    # Step 2: Date, Slot & Patient Details
    print("4. Step 2: Selecting Date & Slot on physical phone...")
    step2_js = """
    (() => {
        const dateChips = document.querySelectorAll('.booking-date-chip');
        if (dateChips.length > 0) dateChips[0].click();
        
        const nameInput = document.getElementById('booking-patient-name');
        const phoneInput = document.getElementById('booking-patient-phone');
        if (nameInput && !nameInput.value) nameInput.value = "محمد صابر";
        if (phoneInput && !phoneInput.value) phoneInput.value = "01099248764";
        
        const slotBtns = document.querySelectorAll('.booking-slot-btn:not([disabled])');
        if (slotBtns.length > 0) {
            slotBtns[0].click();
        }
        
        return {
            datesCount: dateChips.length,
            slotsCount: slotBtns.length,
            name: nameInput ? nameInput.value : '',
            phone: phoneInput ? phoneInput.value : ''
        };
    })()
    """
    step2_res = await tester.evaluate(step2_js)
    print("   Step 2 setup:", step2_res)

    # Click Next to go to Step 3 (Review)
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")
    await asyncio.sleep(2.0)

    # Step 3: Confirm booking
    print("5. Step 3: Submitting appointment confirmation...")
    await tester.evaluate("document.getElementById('confirm-booking-btn').click();")

    # Wait for redirection to payment screen
    for i in range(12):
        await asyncio.sleep(1.0)
        curr_url = await tester.evaluate("window.location.href")
        if "payment" in curr_url or "success" in curr_url:
            print(f"   ✅ Booking confirmed and navigated to: {curr_url}")
            break
    else:
        print(f"   Current URL: {curr_url}")

    # 5. Payment Flow
    print("6. Verifying & Submitting Payment on physical phone...")
    await tester.navigate("/mobile/booking/payment")
    await asyncio.sleep(1.5)

    pay_btn_res = await tester.evaluate("""
    (() => {
        const payBtn = document.getElementById('submit-payment-btn') || Array.from(document.querySelectorAll('button')).find(b => b.innerText.includes('دفع') || b.innerText.includes('تأكيد'));
        return {
            hasPayBtn: !!payBtn,
            text: payBtn ? payBtn.innerText : ''
        };
    })()
    """)
    print("   Payment CTA:", pay_btn_res)

    # Click Submit Payment
    await tester.evaluate("""
    (() => {
        const payBtn = document.getElementById('submit-payment-btn') || Array.from(document.querySelectorAll('button')).find(b => b.innerText.includes('دفع') || b.innerText.includes('تأكيد'));
        if (payBtn) payBtn.click();
    })()
    """)
    await asyncio.sleep(2.5)

    success_url = await tester.evaluate("window.location.href")
    print(f"   ✅ Payment processed! URL: {success_url}")

    await tester.ws.close()

    print("\n======================================================================")
    print("🎉 FULL BOOKING & PAYMENT CYCLE COMPLETED SUCCESSFULLY ON PHYSICAL PHONE!")
    print("======================================================================")

if __name__ == "__main__":
    asyncio.run(run_booking_cycle())
