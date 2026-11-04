import asyncio
import json
import urllib.request
import websockets

async def trace_login():
    req = urllib.request.urlopen("http://127.0.0.1:9222/json")
    pages = json.loads(req.read().decode())
    page = [p for p in pages if p.get("type") == "page"][0]
    ws = await websockets.connect(page["webSocketDebuggerUrl"])
    
    msg_id = 0
    async def call(method, params=None):
        nonlocal msg_id
        msg_id += 1
        await ws.send(json.dumps({"id": msg_id, "method": method, "params": params or {}}))
        while True:
            resp = json.loads(await ws.recv())
            if resp.get("id") == msg_id:
                return resp.get("result", {})
            elif resp.get("method") == "Runtime.consoleAPICalled":
                args = [a.get("value", a.get("description", "")) for a in resp.get("params", {}).get("args", [])]
                print("   [BROWSER CONSOLE]", *args)
            elif resp.get("method") == "Runtime.exceptionThrown":
                print("   [BROWSER EXCEPTION]", resp.get("params", {}).get("exceptionDetails", {}))
            elif resp.get("method") == "Network.responseReceived":
                resp_info = resp.get("params", {}).get("response", {})
                status = resp_info.get("status")
                url = resp_info.get("url")
                print(f"   [HTTP {status}] {url}")

    await call("Runtime.enable")
    await call("Network.enable")
    await call("Page.enable")
    
    print("--- TEST CASE 1: UNREGISTERED PHONE (01000000000) ---")
    print("1. Navigating to /mobile/login...")
    await call("Page.navigate", {"url": "http://10.0.2.2:8002/mobile/login"})
    
    print("Waiting for login form initialization...")
    for _ in range(20):
        await asyncio.sleep(0.5)
        check = await call("Runtime.evaluate", {
            "expression": 'Boolean(document.getElementById("login-form")?.dataset?.loginBound === "true")',
            "returnByValue": True
        })
        if check.get("result", {}).get("value"):
            print("Form initialized!")
            break
    
    fill_unregistered = """
    (() => {
        const phone = document.getElementById("login-phone-input");
        const pass = document.getElementById("login-password-input");
        phone.value = "01000000000";
        phone.dispatchEvent(new Event("input", {bubbles: true}));
        phone.dispatchEvent(new Event("change", {bubbles: true}));
        pass.value = "somepassword";
        pass.dispatchEvent(new Event("input", {bubbles: true}));
        pass.dispatchEvent(new Event("change", {bubbles: true}));
        return "FILLED";
    })()
    """
    await call("Runtime.evaluate", {"expression": fill_unregistered, "returnByValue": True})
    await call("Runtime.evaluate", {"expression": 'document.getElementById("login-submit-btn").click()', "returnByValue": True})
    
    # Wait 2 seconds to see if error appears and ensure NO redirect to register
    await asyncio.sleep(2.0)
    check_err = await call("Runtime.evaluate", {
        "expression": """(() => {
            const errEl = document.getElementById("login-phone-input-error");
            return {
                url: window.location.href,
                errorText: errEl ? errEl.textContent.trim() : null,
                hasErrorClass: errEl ? !errEl.classList.contains("hidden") : false
            };
        })()""",
        "returnByValue": True
    })
    res_err = check_err.get("result", {}).get("value", {})
    print("   Unregistered test result:", res_err)
    assert "register" not in res_err.get("url", ""), "FAILED: Redirected to register!"
    assert "رقم الهاتف غير مسجل لدينا" in res_err.get("errorText", ""), "FAILED: Error message not displayed!"
    print("   ✅ PASS: Did NOT redirect to register, displayed friendly inline error message!")

    print("\n--- TEST CASE 2: VALID MO SABER LOGIN (01099248764) ---")
    fill_valid = """
    (() => {
        const phone = document.getElementById("login-phone-input");
        const pass = document.getElementById("login-password-input");
        phone.value = "01099248764";
        phone.dispatchEvent(new Event("input", {bubbles: true}));
        phone.dispatchEvent(new Event("change", {bubbles: true}));
        pass.value = "mosaber305";
        pass.dispatchEvent(new Event("input", {bubbles: true}));
        pass.dispatchEvent(new Event("change", {bubbles: true}));
        return "FILLED";
    })()
    """
    await call("Runtime.evaluate", {"expression": fill_valid, "returnByValue": True})
    await call("Runtime.evaluate", {"expression": 'document.getElementById("login-submit-btn").click()', "returnByValue": True})
    
    for i in range(10):
        await asyncio.sleep(1.0)
        curr_url = await call("Runtime.evaluate", {"expression": "window.location.href", "returnByValue": True})
        url = curr_url.get("result", {}).get("value")
        print(f"   Sec {i+1}: URL = {url}")
        if "login" not in url:
            print("   ✅ PASS: Successfully logged in and navigated to:", url)
            break
    else:
        raise Exception("FAILED: Did not navigate away from login!")

    await ws.close()

if __name__ == "__main__":
    asyncio.run(trace_login())
