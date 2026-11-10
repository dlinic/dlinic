import asyncio
import json
import os
import urllib.request

import websockets


CDP_PORT = int(os.getenv("CLINICFLOWS_ANDROID_CDP_PORT", "9223"))
NAVIGATION_TIMEOUT_SECONDS = float(os.getenv("CLINICFLOWS_ANDROID_NAVIGATION_TIMEOUT", "60"))
CHAT_CONTROLS_TIMEOUT_SECONDS = float(os.getenv("CLINICFLOWS_ANDROID_CHAT_CONTROLS_TIMEOUT", "90"))


class AndroidChatE2E:
    def __init__(self):
        self.ws = None
        self.message_id = 0

    async def connect(self):
        if self.ws and not self.ws.closed:
            await self.ws.close()
        pages = json.loads(urllib.request.urlopen(f"http://127.0.0.1:{CDP_PORT}/json", timeout=5).read())
        page = next(item for item in pages if item.get("type") == "page")
        self.ws = await websockets.connect(page["webSocketDebuggerUrl"], ping_interval=None, max_size=10_000_000)
        for method in ("Runtime.enable", "Page.enable", "DOM.enable"):
            self.message_id += 1
            await self.ws.send(json.dumps({"id": self.message_id, "method": method, "params": {}}))

    async def call(self, method, params=None, timeout=15):
        if not self.ws or self.ws.closed:
            await self.connect()
        self.message_id += 1
        request_id = self.message_id
        await self.ws.send(json.dumps({"id": request_id, "method": method, "params": params or {}}))
        while True:
            response = json.loads(await asyncio.wait_for(self.ws.recv(), timeout=timeout))
            if response.get("id") == request_id:
                if "error" in response:
                    raise RuntimeError(response["error"].get("message", "WebView command failed"))
                return response.get("result", {})

    async def evaluate(self, expression, timeout=15):
        result = await self.call("Runtime.evaluate", {
            "expression": expression,
            "returnByValue": True,
            "awaitPromise": True,
        }, timeout=timeout)
        if "exceptionDetails" in result:
            raise RuntimeError(result["exceptionDetails"])
        return result.get("result", {}).get("value")

    def current_page(self):
        pages = json.loads(urllib.request.urlopen(f"http://127.0.0.1:{CDP_PORT}/json", timeout=5).read())
        return next(item for item in pages if item.get("type") == "page")

    async def open_chat(self):
        target = "http://127.0.0.1/mobile/telehealth/chat"
        page = self.current_page()
        if not page.get("url", "").startswith(target):
            self.message_id += 1
            await self.ws.send(json.dumps({
                "id": self.message_id,
                "method": "Page.navigate",
                "params": {"url": target},
            }))

        deadline = asyncio.get_running_loop().time() + NAVIGATION_TIMEOUT_SECONDS
        last_url = page.get("url", "")
        while asyncio.get_running_loop().time() < deadline:
            await asyncio.sleep(0.5)
            try:
                page = self.current_page()
                last_url = page.get("url", "")
                if last_url.startswith(target):
                    await self.connect()
                    if await self.evaluate("Boolean(document.body && document.readyState === 'complete')"):
                        return
            except Exception:
                await self.connect()
        raise TimeoutError(f"Chat route did not finish loading; current WebView URL: {last_url}")

    async def wait_for(self, expression, timeout=15):
        deadline = asyncio.get_running_loop().time() + timeout
        while asyncio.get_running_loop().time() < deadline:
            try:
                if await self.evaluate(expression):
                    return True
            except Exception:
                await self.connect()
            await asyncio.sleep(0.25)
        return False


async def main():
    test = AndroidChatE2E()
    await test.connect()

    clinic_id = os.getenv("CLINICFLOWS_ANDROID_PATIENT_CLINIC_ID", "1")
    patient_phone = os.getenv("CLINICFLOWS_ANDROID_PATIENT_PHONE", "01099248764")
    patient_password = os.getenv("CLINICFLOWS_ANDROID_PATIENT_PASSWORD", "mosaber305")
    await test.call("Page.navigate", {"url": f"http://127.0.0.1/mobile/login?role=patient&clinic_id={clinic_id}"})
    login_ready = await test.wait_for(
        "document.getElementById('login-form')?.dataset.loginInitialized === 'true' && document.getElementById('login-form')?.dataset.role === 'patient'",
        timeout=45,
    )
    if not login_ready:
        raise RuntimeError("Patient login screen did not initialize")
    native_bridge_ready = await test.wait_for(
        "Boolean(window.AndroidPOST && window.fetch.toString().includes('AndroidPOST.logPostData'))",
        timeout=15,
    )
    if not native_bridge_ready:
        raise RuntimeError("NativePHP POST bridge did not initialize on the patient login screen")
    await test.evaluate(f"""(() => {{
        const phone = document.getElementById('login-phone-input');
        const password = document.getElementById('login-password-input');
        const set = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
        set.call(phone, {json.dumps(patient_phone)});
        phone.dispatchEvent(new Event('input', {{ bubbles: true }}));
        set.call(password, {json.dumps(patient_password)});
        password.dispatchEvent(new Event('input', {{ bubbles: true }}));
        document.getElementById('login-submit-btn').click();
        return true;
    }})()""")
    login_ok = await test.wait_for("location.pathname.startsWith('/mobile/active-doctor') || location.pathname.startsWith('/mobile/workspaces')", timeout=45)
    if not login_ok:
        state = await test.evaluate("""(() => ({
            url: location.pathname + location.search,
            role: document.getElementById('login-form')?.dataset.role || null,
            phoneLength: document.getElementById('login-phone-input')?.value?.length || 0,
            passwordLength: document.getElementById('login-password-input')?.value?.length || 0,
            alerts: Array.from(document.querySelectorAll('[role=alert], .toast, .alert')).map(node => node.textContent.trim()).filter(Boolean),
            visibleText: document.body.innerText.slice(-700)
        }))()""")
        print(f"Patient login diagnostic: {json.dumps(state, ensure_ascii=False)}", flush=True)
        raise RuntimeError("Patient demo account could not sign in")
    await test.open_chat()
    controls_loaded = await test.wait_for("document.getElementById('chat-screen-root')?.dataset.chatInitialized === 'true' && Boolean(document.getElementById('chat-input') && document.getElementById('btn-send-message') && document.getElementById('direct-doc-input') && document.getElementById('btn-open-stickers'))", timeout=CHAT_CONTROLS_TIMEOUT_SECONDS)
    if not controls_loaded:
        raise RuntimeError("The chat route loaded without its composer controls")
    default_mic_ready = await test.wait_for("document.getElementById('chat-send-icon')?.textContent === 'mic' && !document.getElementById('btn-chat-voice')", timeout=10)
    if not default_mic_ready:
        raise RuntimeError("The patient composer did not initialize with the combined microphone button")
    message = "اختبار محاكي أندرويد للشات " + str(int(asyncio.get_running_loop().time() * 1000))
    await test.evaluate(f"""(() => {{
        const input = document.getElementById('chat-input');
        input.value = {json.dumps(message, ensure_ascii=False)};
        input.dispatchEvent(new Event('input', {{ bubbles: true }}));
        return true;
    }})()""")

    results = []

    async def check(name, passed, detail=""):
        results.append(bool(passed))
        print(f"{'PASS' if passed else 'FAIL'} {name}: {detail}", flush=True)

    await test.evaluate("""(() => {
        const originalFetch = window.__androidChatE2eOriginalFetch || window.fetch.bind(window);
        window.__androidChatE2eOriginalFetch = originalFetch;
        window.__androidChatE2eSends = [];
        window.__androidChatE2eAttachmentFetches = [];
        window.fetch = async (input, init = {}) => {
            const url = typeof input === 'string' ? input : (input?.url || String(input));
            const startedAt = performance.now();
            const response = await originalFetch(input, init);
            if (url.includes('/api/v1/chat/conversations/') && url.includes('/messages') && init.method === 'POST') {
                let requestBody = {};
                try { requestBody = JSON.parse(init.body || '{}'); } catch (_) {}
                window.__androidChatE2eSends.push({
                    status: response.status,
                    elapsedMs: Math.round(performance.now() - startedAt),
                    body: await response.clone().text(),
                    request: { keys: Object.keys(requestBody), messageLength: typeof requestBody.message === 'string' ? requestBody.message.length : null, attachmentCount: Array.isArray(requestBody.attachments) ? requestBody.attachments.length : 0, type: requestBody.type || null }
                });
            }
            if (url.includes('format=json')) {
                window.__androidChatE2eAttachmentFetches.push({ status: response.status, body: await response.clone().text() });
            }
            return response;
        };
        return true;
    })()""")

    controls = await test.evaluate("""(() => ({
        input: !!document.getElementById('chat-input'),
        send: !!document.getElementById('btn-send-message'),
        unifiedFilePicker: !!document.getElementById('direct-doc-input')?.multiple && document.getElementById('direct-doc-input')?.accept === '*/*',
        noSeparateImagePicker: !document.getElementById('direct-image-input') && !document.getElementById('btn-open-gallery'),
        stickers: !!document.getElementById('btn-open-stickers'),
        noSeparateVoiceButton: !document.getElementById('btn-chat-voice'),
        sendMode: document.getElementById('chat-send-icon')?.textContent === 'send',
        keyboardClosed: document.activeElement?.id !== 'chat-input',
        noCalls: !document.querySelector('#chat-screen-root #chat-call-controls, #chat-screen-root #openVideoCallAction, #chat-screen-root a[href*="audio-call"], #chat-screen-root a[href*="video-call"], #chat-screen-root button[aria-label*="مكالمة"], #chat-screen-root button[aria-label*="اتصال"]')
    }))()""")
    await check("Chat controls and initial keyboard state", all(controls.values()), str(controls))

    await test.evaluate(f"""(() => {{
        const input = document.getElementById('chat-input');
        input.value = {json.dumps(message, ensure_ascii=False)};
        input.dispatchEvent(new Event('input', {{ bubbles: true }}));
        window.__androidChatE2eTextInput = {{ length: input.value.length, focused: document.activeElement === input, disabled: input.disabled }};
        document.getElementById('btn-send-message').click();
        return true;
    }})()""")
    text_response_ready = await test.wait_for("window.__androidChatE2eSends.length > 0", timeout=30)
    text_sent = await test.wait_for(f"Array.from(document.querySelectorAll('#chat-messages-stream *')).some(el => el.children.length === 0 && el.textContent.includes({json.dumps(message, ensure_ascii=False)}))", timeout=15)
    text_detail = await test.evaluate("window.__androidChatE2eSends[0] || null")
    input_detail = await test.evaluate("window.__androidChatE2eTextInput || null")
    text_latency_ok = bool(text_detail and text_detail.get("elapsedMs", 10_000) < 5000)
    await check("Text message saved and rendered in under 5 seconds", text_response_ready and text_sent and text_latency_ok, f"input={input_detail}; response={text_detail}")

    baseline_images = await test.evaluate("Array.from(document.querySelectorAll('#chat-messages-stream img')).filter(img => img.complete && img.naturalWidth > 0).length")
    preview_count = await test.evaluate("""(() => {
        const input = document.getElementById('direct-doc-input');
        if (!input?.multiple) return 0;
        const bytes = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), c => c.charCodeAt(0));
        const transfer = new DataTransfer();
        [1, 2, 3, 4, 5].forEach(n => transfer.items.add(new File([bytes], `android-chat-${n}.png`, { type: 'image/png' })));
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        return document.querySelectorAll('#chat-media-tray-items img').length;
    })()""")
    await check("Five image previews in the attachment tray", preview_count == 5, f"{preview_count}/5")

    cleared_tray = await test.evaluate("""(() => {
        document.getElementById('btn-clear-media-tray')?.click();
        return document.getElementById('chat-media-tray')?.classList.contains('hidden') && document.querySelectorAll('#chat-media-tray-items > *').length === 0;
    })()""")
    await check("Clear all selected media hides the tray and clears its scroll content", cleared_tray)

    preview_count = await test.evaluate("""(() => {
        const input = document.getElementById('direct-doc-input');
        const bytes = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), c => c.charCodeAt(0));
        const transfer = new DataTransfer();
        [1, 2, 3, 4, 5].forEach(n => transfer.items.add(new File([bytes], `android-chat-${n}.png`, { type: 'image/png' })));
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        return document.querySelectorAll('#chat-media-tray-items img').length;
    })()""")

    await test.evaluate("""(() => {
        const input = document.getElementById('chat-input');
        input.value = 'خمس صور للتجربة';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        document.getElementById('btn-send-message').click();
        return true;
    })()""")
    images_sent = await test.wait_for(f"Array.from(document.querySelectorAll('#chat-messages-stream img')).filter(img => img.complete && img.naturalWidth > 0).length >= {int(baseline_images) + 5}", timeout=60)
    batch_saved = await test.wait_for("window.__androidChatE2eSends.some(entry => entry.request.attachmentCount === 5 && (() => { try { const body = JSON.parse(entry.body); return body.success === true && (body.messages?.length === 5 || body.data?.messages?.length === 5); } catch (_) { return false; } })())", timeout=30)
    tray_reset = await test.evaluate("document.getElementById('chat-media-tray')?.classList.contains('hidden') && document.querySelectorAll('#chat-media-tray-items > *').length === 0 && document.getElementById('chat-send-icon')?.textContent === 'mic'")
    await check("All five images uploaded and displayed from one selection", images_sent and batch_saved, f"before={baseline_images}; previews={preview_count}")
    await check("Composer and tray reset after sending", tray_reset)

    document_batch = await test.evaluate("""(() => {
        const input = document.getElementById('direct-doc-input');
        const transfer = new DataTransfer();
        const png = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), c => c.charCodeAt(0));
        transfer.items.add(new File([new TextEncoder().encode('%PDF-1.4\\n% first report')], 'android-chat-batch-1.pdf', { type: 'application/pdf' }));
        transfer.items.add(new File([new TextEncoder().encode('%PDF-1.4\\n% second report')], 'android-chat-batch-2.pdf', { type: 'application/pdf' }));
        transfer.items.add(new File([png], 'android-chat-batch-3.png', { type: 'image/png' }));
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        const previewCount = document.querySelectorAll('#chat-media-tray-items > *').length;
        const sendMode = document.getElementById('chat-send-icon')?.textContent === 'send';
        if (previewCount === 3 && sendMode) document.getElementById('btn-send-message').click();
        return { previewCount, sendMode };
    })()""")
    document_batch_saved = await test.wait_for("window.__androidChatE2eSends.some(entry => entry.request.attachmentCount === 3 && (() => { try { const body = JSON.parse(entry.body); const messages = body.messages || body.data?.messages || []; return body.success === true && messages.length === 3; } catch (_) { return false; } })())", timeout=45)
    await check("Select and send multiple files together", document_batch_saved and document_batch.get("previewCount") == 3 and document_batch.get("sendMode"), str(document_batch))

    async def send_file(data_expression, file_name, mime_type, expected_expression, label, timeout=60):
        sends_before = await test.evaluate("window.__androidChatE2eSends.length")
        await test.evaluate(f"""(() => {{
            const input = document.getElementById('direct-doc-input');
            const transfer = new DataTransfer();
            transfer.items.add(new File([{data_expression}], {json.dumps(file_name)}, {{ type: {json.dumps(mime_type)} }}));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', {{ bubbles: true }}));
            const caption = document.getElementById('chat-input');
            caption.value = '';
            caption.dispatchEvent(new Event('input', {{ bubbles: true }}));
            document.getElementById('btn-send-message').click();
            return true;
        }})()""")
        response_ready = await test.wait_for(
            f"window.__androidChatE2eSends.length > {int(sends_before)} && (() => {{ const entry = window.__androidChatE2eSends[window.__androidChatE2eSends.length - 1]; try {{ const body = JSON.parse(entry.body); return [200,201].includes(entry.status) && body.success === true && (body.data?.file_name === {json.dumps(file_name)} || body.messages?.some(message => message.file_name === {json.dumps(file_name)})); }} catch (_) {{ return false; }} }})()",
            timeout=timeout,
        )
        rendered = await test.wait_for(expected_expression, timeout=timeout)
        detail = await test.evaluate("window.__androidChatE2eSends[window.__androidChatE2eSends.length - 1] || null")
        await check(label, response_ready and rendered, str(detail))

    baseline_docs = await test.evaluate("document.querySelectorAll('#chat-messages-stream .chat-doc-card').length")
    await send_file(
        "new TextEncoder().encode('%PDF-1.4\\n% Android chat test')",
        "android-chat-e2e.pdf",
        "application/pdf",
        f"document.querySelectorAll('#chat-messages-stream .chat-doc-card').length > {int(baseline_docs)}",
        "PDF upload and safe JSON download rendering",
    )
    await test.evaluate("(() => { const cards = document.querySelectorAll('#chat-messages-stream .chat-doc-card'); cards[cards.length - 1]?.click(); })()")
    safe_download = await test.wait_for("window.__androidChatE2eAttachmentFetches.some(item => item.status === 200 && JSON.parse(item.body).data_url?.startsWith('data:application/pdf;base64,'))", timeout=30)
    await check("PDF served through JSON without binary WebView response", safe_download)

    baseline_videos = await test.evaluate("document.querySelectorAll('#chat-messages-stream video').length")
    await send_file(
        "new Uint8Array([0,0,0,24,102,116,121,112,109,112,52,50,0,0,0,0,105,115,111,109,0,0,0,0])",
        "android-chat-e2e.mp4",
        "video/mp4",
        f"Array.from(document.querySelectorAll('#chat-messages-stream video')).length > {int(baseline_videos)} && Array.from(document.querySelectorAll('#chat-messages-stream video')).slice(-1).some(video => video.dataset.chatAttachmentReady === 'true' || video.src.startsWith('blob:'))",
        "Video upload and protected preview loading",
    )

    baseline_voice_players = await test.evaluate("document.querySelectorAll('#chat-messages-stream .custom-voice-player').length")
    await send_file(
        "new Uint8Array([26,69,223,163,147,66,130,132,119,101,98,109,66,135,129,4,66,133,129,2,24,83,128,103,65,255,255,255,255,255,255,255,255])",
        "android-chat-e2e.webm",
        "audio/webm",
        f"Array.from(document.querySelectorAll('#chat-messages-stream .custom-voice-player')).length > {int(baseline_voice_players)}",
        "Voice attachment uploaded and player rendered",
    )
    await test.evaluate("Array.from(document.querySelectorAll('#chat-messages-stream .custom-voice-player')).slice(-1)[0]?.querySelector('.btn-voice-toggle')?.click()")
    voice_playback_loaded = await test.wait_for(
        "Array.from(document.querySelectorAll('#chat-messages-stream .custom-voice-player')).slice(-1).some(player => player.querySelector('audio')?.src.startsWith('blob:')) && window.__androidChatE2eAttachmentFetches.some(item => { try { return item.status === 200 && JSON.parse(item.body).mime_type?.startsWith('audio/'); } catch (_) { return false; } })",
        timeout=30,
    )
    await check("Voice playback loads securely on demand", voice_playback_loaded)

    stickers_before = await test.evaluate("document.querySelectorAll('#chat-messages-stream [role=\"img\"]').length")
    sticker_sends_before = await test.evaluate("window.__androidChatE2eSends.length")
    await test.evaluate("""(() => {
        const panel = document.getElementById('chat-sticker-panel');
        const trigger = document.getElementById('btn-open-stickers');
        if (!panel || !trigger) return false;
        if (panel.classList.contains('hidden')) trigger.click();
        const sticker = Array.from(panel.querySelectorAll('[data-sticker]')).find(button => button.dataset.sticker === '👍');
        if (!sticker) return false;
        sticker.click();
        return true;
    })()""")
    sticker_sent = await test.wait_for(f"document.querySelectorAll('#chat-messages-stream [role=\"img\"]').length > {int(stickers_before)}", timeout=45)
    sticker_response = await test.wait_for(
        f"window.__androidChatE2eSends.length > {int(sticker_sends_before)} && (() => {{ const entry = window.__androidChatE2eSends[window.__androidChatE2eSends.length - 1]; try {{ const body = JSON.parse(entry.body); return [200,201].includes(entry.status) && body.success === true && body.data?.type === 'sticker' && body.data?.message === '👍'; }} catch (_) {{ return false; }} }})()",
        timeout=45,
    )
    await check("Sticker sent and rendered", sticker_sent and sticker_response)

    print(f"Android chat E2E: {sum(results)}/{len(results)} passed", flush=True)
    if not all(results):
        raise SystemExit(1)


if __name__ == "__main__":
    asyncio.run(main())
