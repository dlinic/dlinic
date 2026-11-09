import asyncio
import json
import os

from native_android_chat_e2e import AndroidChatE2E


async def main():
    test = AndroidChatE2E()
    await test.connect()
    clinic_id = os.getenv("CLINICFLOWS_ANDROID_DOCTOR_CLINIC_ID", "1")
    phone = os.getenv("CLINICFLOWS_ANDROID_DOCTOR_PHONE", "01234567890")
    password = os.getenv("CLINICFLOWS_ANDROID_DOCTOR_PASSWORD", "123456789")

    await test.call("Page.navigate", {"url": f"http://127.0.0.1/mobile/login?role=doctor&clinic_id={clinic_id}"})
    await test.wait_for("Boolean(document.getElementById('login-form'))", timeout=45)
    await test.call("Page.reload", {"ignoreCache": True})
    login_ready = await test.wait_for(
        "document.getElementById('login-form')?.dataset.loginInitialized === 'true' && document.getElementById('login-form')?.dataset.loginBound === 'true' && document.getElementById('login-form')?.dataset.role === 'doctor'",
        timeout=45,
    )
    if not login_ready:
        raise RuntimeError("Doctor login screen did not initialize")
    native_bridge_ready = await test.wait_for(
        "Boolean(window.AndroidPOST && window.fetch.toString().includes('AndroidPOST.logPostData'))",
        timeout=15,
    )
    if not native_bridge_ready:
        raise RuntimeError("NativePHP POST bridge did not initialize on the doctor login screen")

    login_fields = await test.evaluate(f"""(() => {{
        const phone = document.getElementById('login-phone-input');
        const password = document.getElementById('login-password-input');
        const set = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
        set.call(phone, {json.dumps(phone)});
        phone.dispatchEvent(new Event('input', {{ bubbles: true }}));
        phone.dispatchEvent(new Event('change', {{ bubbles: true }}));
        set.call(password, {json.dumps(password)});
        password.dispatchEvent(new Event('input', {{ bubbles: true }}));
        password.dispatchEvent(new Event('change', {{ bubbles: true }}));
        const result = {{ phoneLength: phone.value.length, passwordLength: password.value.length }};
        document.activeElement?.blur();
        return result;
    }})()""")
    print(f"Doctor login fields typed: {json.dumps(login_fields)}", flush=True)
    await test.evaluate("document.getElementById('login-submit-btn').click()")
    login_ok = await test.wait_for("location.pathname.startsWith('/mobile/doctor-admin/')", timeout=45)
    if not login_ok:
        state = await test.evaluate("""(() => ({
            url: location.pathname + location.search,
            phoneLength: document.getElementById('login-phone-input')?.value?.length || 0,
            passwordLength: document.getElementById('login-password-input')?.value?.length || 0,
            alerts: Array.from(document.querySelectorAll('[role=alert], .toast, .alert')).map(node => node.textContent.trim()).filter(Boolean),
            visibleText: document.body.innerText.slice(-700)
        }))()""")
        print(f"Doctor login diagnostic: {json.dumps(state, ensure_ascii=False)}", flush=True)
        raise RuntimeError("Doctor demo account could not sign in")

    await test.call("Page.navigate", {"url": "http://127.0.0.1/mobile/doctor-admin/chat-inbox"})
    inbox_ready = await test.wait_for(
        "Boolean(document.getElementById('doctor-chat-input') && document.getElementById('doctor-chat-file-input')?.multiple && typeof window.sendDoctorMessage === 'function' && typeof window.openChatConversation === 'function')",
        timeout=45,
    )
    if not inbox_ready:
        raise RuntimeError("Doctor chat inbox did not load")
    native_bridge_ready = await test.wait_for(
        "Boolean(window.AndroidPOST && window.fetch.toString().includes('AndroidPOST.logPostData'))",
        timeout=15,
    )
    if not native_bridge_ready:
        raise RuntimeError("NativePHP POST bridge did not initialize on the doctor chat screen")

    card_handler_ready = await test.wait_for("typeof document.querySelector('.chat-item-card')?.onclick === 'function'", timeout=15)
    conversation_opened = await test.evaluate("""(() => {
        const card = document.querySelector('.chat-item-card[data-chat-id="1"]') || document.querySelector('.chat-item-card');
        if (!card || typeof card.onclick !== 'function') return false;
        card.click();
        return true;
    })()""")
    drawer_opened = await test.wait_for(
        "(() => { const drawer = document.getElementById('active-chat-drawer'); return !!drawer && !drawer.classList.contains('opacity-0') && !drawer.classList.contains('pointer-events-none') && !drawer.querySelector('div')?.classList.contains('translate-y-full') && !!currentChatId; })()",
        timeout=15,
    )
    if not card_handler_ready or not conversation_opened or not drawer_opened:
        raise RuntimeError("Doctor conversation drawer did not open from the patient list")
    default_mic = await test.wait_for("document.getElementById('doctor-chat-send-icon')?.textContent === 'mic' && !document.getElementById('doctor-chat-voice-button')", timeout=10)
    if not default_mic:
        raise RuntimeError("Doctor composer did not initialize with the combined microphone button")
    message = "اختبار رد الطبيب من محاكي أندرويد " + str(int(asyncio.get_running_loop().time() * 1000))
    await test.evaluate(f"""(() => {{
        const input = document.getElementById('doctor-chat-input');
        input.value = {json.dumps(message, ensure_ascii=False)};
        input.dispatchEvent(new Event('input', {{ bubbles: true }}));
        return true;
    }})()""")
    await test.wait_for("document.querySelectorAll('#chat-messages-container > div').length > 0", timeout=15)

    await test.evaluate("""(() => {
        const originalFetch = window.fetch.bind(window);
        window.__doctorChatE2eSends = [];
        window.__doctorChatE2eAttachments = [];
        window.__doctorChatE2eRequests = [];
        window.fetch = async (input, init = {}) => {
            const url = typeof input === 'string' ? input : (input?.url || String(input));
            const startedAt = performance.now();
            if (url.includes('/api/v1/chat/conversations/') && url.includes('/messages') && init.method === 'POST') {
                let request = {};
                try { request = JSON.parse(init.body || '{}'); } catch (_) {}
                window.__doctorChatE2eRequests.push({ state: 'started', type: request.type || 'text', messageLength: request.message?.length || 0, attachmentCount: Array.isArray(request.attachments) ? request.attachments.length : 0 });
            }
            const response = await originalFetch(input, init);
            if (url.includes('/api/v1/chat/conversations/') && url.includes('/messages') && init.method === 'POST') {
                const body = await response.clone().json().catch(() => ({}));
                const elapsedMs = Math.round(performance.now() - startedAt);
                window.__doctorChatE2eSends.push({ status: response.status, success: body.success === true, data: body.data || null, message: body.message || null, errors: body.errors || null, elapsedMs });
                window.__doctorChatE2eRequests.push({ state: 'finished', status: response.status, type: body.data?.type || null, elapsedMs });
            }
            if (url.includes('/messages/') && url.includes('/attachment') && url.includes('format=json')) {
                const body = await response.clone().json().catch(() => ({}));
                window.__doctorChatE2eAttachments.push({
                    status: response.status, success: body.success === true, filename: body.filename || null,
                    mime_type: body.mime_type || null, hasDataUrl: typeof body.data_url === 'string' && body.data_url.startsWith('data:')
                });
            }
            return response;
        };
        return true;
    })()""")

    results = []

    async def check(name, passed, detail=""):
        results.append(bool(passed))
        print(f"{'PASS' if passed else 'FAIL'} {name}: {detail}", flush=True)

    controls = await test.evaluate("""(() => ({
        text: !!document.getElementById('doctor-chat-input'),
        send: !!document.getElementById('doctor-chat-send-btn'),
        multiFile: !!document.getElementById('doctor-chat-file-input')?.multiple,
        sticker: !!document.getElementById('doctor-chat-sticker-button'),
        noSeparateVoiceButton: !document.getElementById('doctor-chat-voice-button'),
        sendMode: document.getElementById('doctor-chat-send-icon')?.textContent === 'send',
        chatSelected: typeof currentChatId !== 'undefined' && !!currentChatId,
        noCalls: !document.querySelector('#active-chat-drawer #chat-patient-call-link, #active-chat-drawer #openVideoCallAction, #active-chat-drawer a[href*="audio-call"], #active-chat-drawer a[href*="video-call"], #active-chat-drawer button[aria-label*="مكالمة"], #active-chat-drawer button[aria-label*="اتصال"]')
    }))()""")
    await check("Doctor login and Messenger controls", all(controls.values()), str(controls))

    await test.evaluate(f"""(() => {{
        const input = document.getElementById('doctor-chat-input');
        const button = document.getElementById('doctor-chat-send-btn');
        window.__doctorChatE2eOriginalSend = window.sendDoctorMessage;
        window.__doctorChatE2eSendCalls = 0;
        window.sendDoctorMessage = async (...args) => {{
            window.__doctorChatE2eSendCalls++;
            window.__doctorChatE2eSendPromise = window.__doctorChatE2eOriginalSend(...args);
            return window.__doctorChatE2eSendPromise;
        }};
        input.value = {json.dumps(message, ensure_ascii=False)};
        input.dispatchEvent(new Event('input', {{ bubbles: true }}));
        window.__doctorChatE2eTextDebug = {{ disabledBeforeClick: button.disabled, inputLength: input.value.length, currentChatId }};
        button.click();
        return true;
    }})()""")
    text_send_completion = await test.evaluate("Promise.race([window.__doctorChatE2eSendPromise.then(() => 'resolved', error => 'rejected: ' + error.message), new Promise(resolve => setTimeout(() => resolve('pending'), 25000))])", timeout=30)
    if text_send_completion != "resolved":
        print(f"Doctor text send completion: {text_send_completion}", flush=True)
    text_sent = await test.wait_for(
        f"window.__doctorChatE2eSends.some(x => [200,201].includes(x.status) && x.success && x.data?.message === {json.dumps(message, ensure_ascii=False)}) && Array.from(document.querySelectorAll('#chat-messages-container p')).some(p => p.textContent === {json.dumps(message, ensure_ascii=False)})",
        timeout=10,
    )
    if not text_sent:
        diagnostic = await test.evaluate("""(() => ({
            sends: window.__doctorChatE2eSends || [],
            requests: window.__doctorChatE2eRequests || [],
            sendCalls: window.__doctorChatE2eSendCalls || 0,
            textDebug: window.__doctorChatE2eTextDebug || null,
            buttonDisabled: document.getElementById('doctor-chat-send-btn')?.disabled || false,
            visible: document.getElementById('chat-messages-container')?.innerText.slice(-500) || null,
            inputValue: document.getElementById('doctor-chat-input')?.value || null,
            currentChatId: typeof currentChatId === 'undefined' ? null : currentChatId
        }))()""")
        print(f"Doctor text reply diagnostic: {json.dumps(diagnostic, ensure_ascii=False)}", flush=True)
    text_send_result = await test.evaluate(f"window.__doctorChatE2eSends.find(x => x.data?.message === {json.dumps(message, ensure_ascii=False)}) || null")
    text_latency_ok = bool(text_send_result and text_send_result.get("elapsedMs", 10000) < 5000)
    await check("Doctor text reply saved and rendered in under 5 seconds", text_sent and text_latency_ok, f"send={text_send_completion}; elapsed={text_send_result.get('elapsedMs') if text_send_result else None}ms")
    await test.wait_for("!document.getElementById('doctor-chat-send-btn')?.disabled && document.getElementById('doctor-chat-send-icon')?.textContent === 'mic'", timeout=10)

    image_batch = await test.evaluate("""(() => {
        document.getElementById('doctor-chat-clear-media')?.click();
        const input = document.getElementById('doctor-chat-file-input');
        const transfer = new DataTransfer();
        const bytes = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), c => c.charCodeAt(0));
        transfer.items.add(new File([bytes], 'android-doctor-image-1.png', { type: 'image/png' }));
        transfer.items.add(new File([bytes], 'android-doctor-image-2.png', { type: 'image/png' }));
        input.files = transfer.files;
        window.uploadDoctorAttachment(input);
        const selected = selectedDoctorAttachmentFiles.map(file => file.name);
        const previews = document.getElementById('doctor-chat-media-items')?.children.length || 0;
        const trayVisible = !document.getElementById('doctor-chat-media-tray')?.classList.contains('hidden');
        const sendMode = document.getElementById('doctor-chat-send-icon')?.textContent === 'send';
        if (selected.length === 2 && previews === 2 && trayVisible && sendMode) document.getElementById('doctor-chat-send-btn').click();
        return { selected, previews, trayVisible, sendMode };
    })()""")
    print(f"Doctor image selection: {json.dumps(image_batch, ensure_ascii=False)}", flush=True)
    image_selection_ok = bool(image_batch and image_batch.get("selected") == ["android-doctor-image-1.png", "android-doctor-image-2.png"] and image_batch.get("previews") == 2 and image_batch.get("trayVisible") and image_batch.get("sendMode"))
    images_sent = await test.wait_for(
        "window.__doctorChatE2eSends.filter(x => [200,201].includes(x.status) && x.success && ['android-doctor-image-1.png', 'android-doctor-image-2.png'].includes(x.data?.file_name)).length === 2",
        timeout=60,
    )
    images_rendered = await test.wait_for(
        "(() => { const names = new Set(['android-doctor-image-1.png', 'android-doctor-image-2.png']); const images = Array.from(document.querySelectorAll('#chat-messages-container img[data-chat-attachment-src]')).filter(image => names.has(image.alt)).slice(-2); return images.length === 2 && images.every(image => image.dataset.chatAttachmentReady === 'true'); })()",
        timeout=60,
    )
    batch_cleared = await test.wait_for("!document.getElementById('doctor-chat-send-btn')?.disabled && selectedDoctorAttachmentFiles.length === 0 && document.getElementById('doctor-chat-send-icon')?.textContent === 'mic'", timeout=30)
    if not (images_sent and images_rendered and batch_cleared):
        diagnostic = await test.evaluate("""(() => ({ sends: window.__doctorChatE2eSends || [], selected: selectedDoctorAttachmentFiles.map(file => file.name), previews: document.getElementById('doctor-chat-media-items')?.children.length, trayHidden: document.getElementById('doctor-chat-media-tray')?.classList.contains('hidden'), icon: document.getElementById('doctor-chat-send-icon')?.textContent, images: Array.from(document.querySelectorAll('#chat-messages-container img[data-chat-attachment-src]')).slice(-4).map(image => ({ alt: image.alt, ready: image.dataset.chatAttachmentReady, src: !!image.src, width: image.naturalWidth })) }))()""")
        print(f"Doctor image batch diagnostic: {json.dumps(diagnostic, ensure_ascii=False)}", flush=True)
    await check("Doctor sends multiple images", image_selection_ok and images_sent and images_rendered and batch_cleared)

    baseline_videos = await test.evaluate("document.querySelectorAll('#chat-messages-container video').length")
    mixed_batch = await test.evaluate("""(() => {
        document.getElementById('doctor-chat-clear-media')?.click();
        const input = document.getElementById('doctor-chat-file-input');
        const transfer = new DataTransfer();
        transfer.items.add(new File([new TextEncoder().encode('%PDF-1.4\\n% doctor chat')], 'android-doctor-report.pdf', { type: 'application/pdf' }));
        transfer.items.add(new File([new Uint8Array([0,0,0,24,102,116,121,112,109,112,52,50,0,0,0,0,105,115,111,109,0,0,0,0])], 'android-doctor-video.mp4', { type: 'video/mp4' }));
        input.files = transfer.files;
        window.uploadDoctorAttachment(input);
        const selected = selectedDoctorAttachmentFiles.map(file => file.name);
        const previews = document.getElementById('doctor-chat-media-items')?.children.length || 0;
        const trayVisible = !document.getElementById('doctor-chat-media-tray')?.classList.contains('hidden');
        const sendMode = document.getElementById('doctor-chat-send-icon')?.textContent === 'send';
        if (selected.length === 2 && previews === 2 && trayVisible && sendMode) document.getElementById('doctor-chat-send-btn').click();
        return { selected, previews, trayVisible, sendMode };
    })()""")
    print(f"Doctor mixed selection: {json.dumps(mixed_batch, ensure_ascii=False)}", flush=True)
    mixed_selection_ok = bool(mixed_batch and mixed_batch.get("selected") == ["android-doctor-report.pdf", "android-doctor-video.mp4"] and mixed_batch.get("previews") == 2 and mixed_batch.get("trayVisible") and mixed_batch.get("sendMode"))
    mixed_sent = await test.wait_for(
        "window.__doctorChatE2eSends.some(x => [200,201].includes(x.status) && x.success && x.data?.file_name === 'android-doctor-report.pdf') && window.__doctorChatE2eSends.some(x => [200,201].includes(x.status) && x.success && x.data?.file_name === 'android-doctor-video.mp4')",
        timeout=60,
    )
    video_ready = await test.wait_for(
        f"Array.from(document.querySelectorAll('#chat-messages-container video')).length > {int(baseline_videos)} && Array.from(document.querySelectorAll('#chat-messages-container video')).slice(-1).some(video => video.dataset.chatAttachmentReady === 'true')",
        timeout=60,
    )
    mixed_cleared = await test.wait_for("!document.getElementById('doctor-chat-send-btn')?.disabled && selectedDoctorAttachmentFiles.length === 0 && document.getElementById('doctor-chat-send-icon')?.textContent === 'mic'", timeout=30)
    if not (mixed_sent and video_ready and mixed_cleared):
        diagnostic = await test.evaluate("""(() => ({ sends: window.__doctorChatE2eSends || [], selected: selectedDoctorAttachmentFiles.map(file => file.name), previews: document.getElementById('doctor-chat-media-items')?.children.length, trayHidden: document.getElementById('doctor-chat-media-tray')?.classList.contains('hidden'), icon: document.getElementById('doctor-chat-send-icon')?.textContent, videos: Array.from(document.querySelectorAll('#chat-messages-container video')).slice(-3).map(video => ({ ready: video.dataset.chatAttachmentReady, src: !!video.src })) }))()""")
        print(f"Doctor mixed batch diagnostic: {json.dumps(diagnostic, ensure_ascii=False)}", flush=True)
    await check("Doctor sends PDF and video from one selection", mixed_selection_ok and mixed_sent and video_ready and mixed_cleared)

    await test.evaluate("""(() => {
        const row = Array.from(document.querySelectorAll('#chat-messages-container > div')).reverse().find(el => el.textContent.includes('android-doctor-report.pdf'));
        row?.querySelector('a')?.click();
        return !!row;
    })()""")
    pdf_ready = await test.wait_for(
        "window.__doctorChatE2eAttachments.some(x => x.status === 200 && x.success && x.filename === 'android-doctor-report.pdf' && x.hasDataUrl)",
        timeout=30,
    )
    await check("Doctor protected PDF download uses safe JSON", pdf_ready)

    stickers_before = await test.evaluate("document.querySelectorAll('#chat-messages-container [role=\"img\"]').length")
    sends_before = await test.evaluate("window.__doctorChatE2eSends.length")
    await test.evaluate("""(() => {
        document.getElementById('doctor-chat-sticker-button').click();
        Array.from(document.querySelectorAll('#doctor-chat-sticker-panel button')).find(button => button.textContent.trim() === '👍')?.click();
        return true;
    })()""")
    sticker_sent = await test.wait_for(
        f"window.__doctorChatE2eSends.length > {int(sends_before)} && window.__doctorChatE2eSends.slice({int(sends_before)}).some(x => [200,201].includes(x.status) && x.success && x.data?.type === 'sticker' && x.data?.message === '👍') && document.querySelectorAll('#chat-messages-container [role=\"img\"]').length > {int(stickers_before)}",
        timeout=30,
    )
    await check("Doctor sticker sent and rendered", sticker_sent)

    await test.evaluate("document.getElementById('doctor-chat-clear-media')?.click()")
    await test.wait_for("!document.getElementById('doctor-chat-send-btn')?.disabled && selectedDoctorAttachmentFiles.length === 0 && document.getElementById('doctor-chat-send-icon')?.textContent === 'mic'", timeout=10)
    sends_before = await test.evaluate("window.__doctorChatE2eSends.length")
    await test.evaluate("document.getElementById('doctor-chat-send-btn').click()")
    recording_started = await test.wait_for("document.getElementById('doctor-chat-send-icon')?.textContent.includes('stop_circle')", timeout=20)
    if not recording_started:
        diagnostic = await test.evaluate("""(async () => ({
            button: document.getElementById('doctor-chat-send-btn')?.innerHTML || null,
            mediaRecorder: typeof MediaRecorder,
            getUserMedia: !!navigator.mediaDevices?.getUserMedia,
            microphone: await navigator.permissions?.query({ name: 'microphone' }).then(result => result.state).catch(() => 'unavailable'),
            tail: document.body.innerText.slice(-500)
        }))()""")
        print(f"Doctor voice recording did not start: {json.dumps(diagnostic, ensure_ascii=False)}", flush=True)
    if recording_started:
        await asyncio.sleep(1.5)
        await test.evaluate("document.getElementById('doctor-chat-send-btn').click()")
    voice_sent = await test.wait_for(
        f"window.__doctorChatE2eSends.length > {int(sends_before)} && window.__doctorChatE2eSends.slice({int(sends_before)}).some(x => [200,201].includes(x.status) && x.success && x.data?.type === 'voice' && x.data?.file_name?.startsWith('voice-note-')) && Array.from(document.querySelectorAll('#chat-messages-container audio')).slice(-1).some(audio => audio.dataset.chatAttachmentReady === 'true')",
        timeout=45,
    ) if recording_started else False
    if recording_started and not voice_sent:
        diagnostic = await test.evaluate("""(() => ({
            button: document.getElementById('doctor-chat-send-btn')?.innerHTML || null,
            sends: (window.__doctorChatE2eSends || []).slice(-3),
            audio: Array.from(document.querySelectorAll('#chat-messages-container audio')).slice(-2).map(item => ({ src: item.src, ready: item.dataset.chatAttachmentReady, loading: item.dataset.chatAttachmentLoading, media: item.dataset.chatAttachmentSrc }))
        }))()""")
        print(f"Doctor voice message diagnostic: {json.dumps(diagnostic, ensure_ascii=False)}", flush=True)
    await check("Doctor records and sends microphone audio", voice_sent)

    print(f"Doctor Android chat E2E: {sum(results)}/{len(results)} passed", flush=True)
    if not all(results):
        raise SystemExit(1)


if __name__ == "__main__":
    asyncio.run(main())
