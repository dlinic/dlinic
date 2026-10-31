<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>{{ !empty($data['audio_only']) ? 'مكالمة صوتية' : 'استشارة فيديو مباشرة' }} - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white" id="videoCallContainer" data-audio-only="{{ !empty($data['audio_only']) ? 'true' : 'false' }}">
        
        <!-- 🔹 1. كانفاس الفيديو المركزي وطبقة الانتظار -->
        <x-mobile.telehealth.video.waiting-canvas 
            :doctorName="$data['doctor_name'] ?? 'طبيب العيادة'"
            :specialty="$data['specialty'] ?? 'الاستشارات الطبية المتخصصة'"
            :doctorAvatar="$data['doctor_avatar'] ?? asset('images/default-doctor.svg')"
            :initialStatusText="$data['status'] ?? 'لا توجد مكالمة فيديو مرتبطة بهذا الموعد.'"
        />

        <!-- 🔹 2. الهيدر العلوي ونافذة الكاميرا المصغرة (PiP) -->
        <x-mobile.telehealth.video.video-header 
            :doctorName="$data['doctor_name'] ?? 'طبيب العيادة'"
            :backUrl="$data['back_url'] ?? route('mobile.telehealth.chat')"
            :patientAvatar="$data['patient_avatar'] ?? asset('images/default-avatar.svg')"
        />

        <!-- 🔹 3. شريط تنبيه الأذونات عند الحاجة -->
        <div id="permissionAlert" class="hidden relative z-20 mx-4 p-3 rounded-2xl bg-rose-600/90 text-white text-xs flex items-center gap-2 border border-rose-500/30 shadow-lg">
            <span class="material-symbols-outlined text-lg shrink-0">warning</span>
            <span id="permissionAlertMsg">يرجى السماح بالوصول إلى الكاميرا والمايكروفون لبدء المكالمة.</span>
        </div>

        <!-- 🔹 4. لوحة أزرار التحكم السفلية العائمة -->
        @if(($data['authorized'] ?? false) && !empty($data['room_id']))
            <x-mobile.telehealth.video.call-controls
                :chatUrl="$data['back_url'] ?? route('mobile.telehealth.chat')"
            />
        @else
            <div class="relative z-20 p-5 pb-6 text-center space-y-3">
                <p class="text-xs text-slate-300">لا يمكن تشغيل الكاميرا قبل وجود موعد فيديو مؤكد.</p>
                <a href="{{ route('mobile.booking', ['visit_type' => 'online']) }}" class="inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all shadow-md active:scale-95">
                    <span class="material-symbols-outlined text-base">video_camera_front</span>
                    <span>حجز موعد استشارة فيديو أونلاين</span>
                </a>
            </div>
        @endif

        <!-- 🔹 5. نافذة تأكيد إنهاء المكالمة السفلية المحتواة داخل إطار الهاتف -->
        <x-mobile.telehealth.video.end-call-modal />

    </div>

    <!-- 🔹 6. محرك التفاعل والاتصال WebRTC & UI Engine -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const config = {
            authorized: @json((bool) ($data['authorized'] ?? false)),
            audioOnly: @json((bool) ($data['audio_only'] ?? false)),
            callId: 0,
            roomId: @json($data['room_id'] ?? null),
            userRole: @json($data['user_role'] ?? null),
            offerCreator: false,
            iceServers: [],
            bootstrapUrl: @json($data['bootstrap_url'] ?? url('/api/v1/video-calls/bootstrap')),
            signalUrl: null,
            pollUrl: null,
            startUrl: null,
            endUrl: null,
            exitUrl: @json($data['exit_url'] ?? route('mobile.telehealth.chat'))
        };

        const localVideo = document.getElementById('localVideo');
        const localAvatarFallback = document.getElementById('localAvatarFallback');
        const remoteVideo = document.getElementById('remoteVideo');
        const remotePlaceholder = document.getElementById('remotePlaceholder');
        const connectionStatusText = document.getElementById('connectionStatusText');
        const callDurationDisplay = document.getElementById('callDurationDisplay');
        const toggleMicBtn = document.getElementById('toggleMicBtn');
        const micIcon = document.getElementById('micIcon');
        const toggleCamBtn = document.getElementById('toggleCamBtn');
        const camIcon = document.getElementById('camIcon');
        const flipCamBtn = document.getElementById('flipCamBtn');
        const endCallBtn = document.getElementById('endCallBtn');
        const localMicIndicator = document.getElementById('localMicIndicator');
        const localCamIndicator = document.getElementById('localCamIndicator');
        const permissionAlert = document.getElementById('permissionAlert');
        const permissionAlertMsg = document.getElementById('permissionAlertMsg');

        // عناصر مودال إنهاء المكالمة
        const endCallWrapper = document.getElementById('end-call-modal-wrapper');
        const endCallBackdrop = document.getElementById('end-call-backdrop');
        const endCallSheet = document.getElementById('end-call-sheet');
        const btnConfirmEnd = document.getElementById('btn-confirm-end-call');

        const authHeaders = (includeJson = false) => {
            const headers = { Accept: 'application/json' };
            const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token');
            const clinicId = localStorage.getItem('myclinic_clinic_id');
            if (token) headers.Authorization = `Bearer ${token}`;
            if (clinicId) headers['X-Clinic-ID'] = clinicId;
            if (includeJson) headers['Content-Type'] = 'application/json';
            return headers;
        };

        function showAccessError(message) {
            if (permissionAlertMsg) permissionAlertMsg.textContent = message;
            if (permissionAlert) permissionAlert.classList.remove('hidden');
            if (connectionStatusText) connectionStatusText.textContent = message;
        }

        async function bootstrapCall() {
            if (!config.roomId) {
                showAccessError('لا توجد غرفة فيديو مرتبطة بهذا الموعد.');
                return false;
            }

            const separator = config.bootstrapUrl.includes('?') ? '&' : '?';
            const bootstrapUrl = config.bootstrapUrl.includes('room_id=')
                ? config.bootstrapUrl
                : `${config.bootstrapUrl}${separator}room_id=${encodeURIComponent(config.roomId)}`;

            try {
                const response = await fetch(bootstrapUrl, { headers: authHeaders(), credentials: 'same-origin' });
                const result = await response.json();
                if (!response.ok || !result.success || !result.data) throw new Error(result.message || 'تعذر التحقق من صلاحية المكالمة.');
                Object.assign(config, result.data, {
                    authorized: true,
                    userRole: result.data.role,
                    offerCreator: result.data.offer_creator,
                    signalUrl: result.data.signal_url,
                    pollUrl: result.data.poll_url,
                    startUrl: result.data.start_url,
                    endUrl: result.data.end_url,
                });
                return true;
            } catch (error) {
                if (!config.authorized) {
                    showAccessError(error.message || 'لا يمكن الدخول إلى هذه المكالمة حالياً.');
                }
                return false;
            }
        }

        let localStream = null;
        let peerConnection = null;
        let pendingIceCandidates = [];
        let currentFacingMode = 'user';
        let callTimerInterval = null;
        let callSeconds = 0;
        let isMicMuted = false;
        let isCamOff = false;
        let isCleaningUp = false;
        let lastSignalId = 0;
        let offerStarted = false;
        let pollingSignals = false;

        // 🌟 1. التحكم بمودال إنهاء المكالمة
        window.openEndCallModal = function () {
            if (!endCallWrapper || !endCallSheet || !endCallBackdrop) return;
            endCallWrapper.classList.remove('hidden');
            setTimeout(() => {
                endCallBackdrop.classList.remove('opacity-0');
                endCallSheet.classList.remove('translate-y-full');
            }, 10);
        };

        window.closeEndCallModal = function () {
            if (!endCallWrapper || !endCallSheet || !endCallBackdrop) return;
            endCallBackdrop.classList.add('opacity-0');
            endCallSheet.classList.add('translate-y-full');
            setTimeout(() => {
                endCallWrapper.classList.add('hidden');
            }, 300);
        };

        if (endCallBtn) {
            endCallBtn.addEventListener('click', window.openEndCallModal);
        }

        if (btnConfirmEnd) {
            btnConfirmEnd.addEventListener('click', function () {
                window.closeEndCallModal();
                cleanupAndExit();
            });
        }

        // 🌟 2. تشغيل وسائط الكاميرا والمايكروفون
        async function startLocalStream() {
            try {
                if (localStream) {
                    localStream.getTracks().forEach(t => t.stop());
                }
                const constraints = {
                    audio: true,
                    video: config.audioOnly ? false : {
                        facingMode: currentFacingMode,
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
                if (!navigator.mediaDevices?.getUserMedia) {
                    throw new Error('يتطلب الاتصال فتح التطبيق عبر HTTPS أو localhost مع دعم الميكروفون.');
                }

                try {
                    localStream = await navigator.mediaDevices.getUserMedia(constraints);
                } catch (deviceErr) {
                    if (config.audioOnly) throw deviceErr;
                    localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
                    isCamOff = true;
                    showAccessError('الكاميرا غير متاحة؛ تستمر المكالمة بالصوت فقط.');
                }

                if (!localStream?.getAudioTracks().length) throw new Error('تعذر تشغيل الميكروفون.');

                if (localVideo && localStream) {
                    localVideo.srcObject = localStream;
                    localVideo.style.opacity = isCamOff || config.audioOnly ? '0' : '1';
                }
                if (!isCamOff && permissionAlert) permissionAlert.classList.add('hidden');
                if (config.audioOnly) {
                    document.getElementById('pip-container')?.classList.add('hidden');
                    document.getElementById('remoteVideo')?.classList.add('hidden');
                    toggleCamBtn?.classList.add('hidden');
                    flipCamBtn?.classList.add('hidden');
                }
                return true;
            } catch (err) {
                showAccessError(err.message || 'تعذر تشغيل الميكروفون. تحقق من الإذن ثم حاول مرة أخرى.');
                if (localAvatarFallback) {
                    localAvatarFallback.classList.remove('opacity-0');
                }
                return false;
            }
        }

        // 🌟 3. إنشاء اتصال الـ WebRTC
        function createPeerConnection() {
            if (peerConnection) return peerConnection;

            peerConnection = new RTCPeerConnection({ iceServers: config.iceServers });

            if (localStream) {
                localStream.getTracks().forEach(track => {
                    peerConnection.addTrack(track, localStream);
                });
            }

            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    sendSignal('ice-candidate', { candidate: event.candidate });
                }
            };

            peerConnection.ontrack = (event) => {
                if (event.streams && event.streams[0]) {
                    if (remoteVideo) {
                        remoteVideo.srcObject = event.streams[0];
                        remoteVideo.classList.remove('hidden');
                    }
                    if (remotePlaceholder) remotePlaceholder.classList.add('hidden');
                    startCallTimer();
                }
            };

            peerConnection.onconnectionstatechange = () => {
                if (peerConnection.connectionState === 'connected') {
                    if (connectionStatusText) connectionStatusText.textContent = 'متصل بجودة عالية HD';
                } else if (peerConnection.connectionState === 'disconnected' || peerConnection.connectionState === 'failed') {
                    if (connectionStatusText) connectionStatusText.textContent = 'انقطع الاتصال بالطرف الآخر';
                }
            };

            return peerConnection;
        }

        // 🌟 4. إرسال إشارات Signaling
        async function sendSignal(type, payload) {
            try {
                const response = await fetch(config.signalUrl, {
                    method: 'POST',
                    headers: authHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify({ type, payload })
                });
                if (!response.ok) throw new Error('تعذر حفظ إشارة الاتصال.');
            } catch (err) {
                console.warn('Signaling dispatch error:', err);
            }
        }

        // 🌟 5. معالجة الإشارات المستلمة
        function normalizeSessionDescription(description) {
            if (!description || typeof description.sdp !== "string") return description;
            const sdp = description.sdp.replace(/\r\n/g, "\n").replace(/\r/g, "\n").replace(/\n/g, "\r\n");
            return {
                type: description.type,
                sdp: sdp.endsWith("\r\n") ? sdp : sdp + "\r\n",
            };
        }

        async function flushPendingIceCandidates(pc) {
            const candidates = pendingIceCandidates;
            pendingIceCandidates = [];
            for (const candidate of candidates) {
                await pc.addIceCandidate(new RTCIceCandidate(candidate));
            }
        }

        function normalizeIceCandidate(payload) {
            const candidate = payload?.candidate;
            if (typeof candidate !== 'string') return candidate;

            return {
                candidate,
                sdpMid: payload.sdpMid ?? null,
                sdpMLineIndex: payload.sdpMLineIndex ?? null,
            };
        }

        async function handleSignal(data) {
            const pc = createPeerConnection();

            if (data.type === 'offer') {
                try {
                    await pc.setRemoteDescription(normalizeSessionDescription(data.payload.sdp));
                    await flushPendingIceCandidates(pc);
                    const answer = await pc.createAnswer();
                    await pc.setLocalDescription(answer);
                    await sendSignal('answer', { sdp: normalizeSessionDescription(pc.localDescription) });
                } catch (err) {
                    console.error('Error handling offer:', err);
                }
            } else if (data.type === 'answer') {
                try {
                    await pc.setRemoteDescription(normalizeSessionDescription(data.payload.sdp));
                    await flushPendingIceCandidates(pc);
                } catch (err) {
                    console.error('Error handling answer:', err);
                }
            } else if (data.type === 'ice-candidate') {
                try {
                    const candidate = normalizeIceCandidate(data.payload);
                    if (candidate) {
                        if (!pc.remoteDescription) {
                            pendingIceCandidates.push(candidate);
                            return;
                        }
                        await pc.addIceCandidate(new RTCIceCandidate(candidate));
                    }
                } catch (err) {
                    console.error('Error adding ICE candidate:', err);
                }
            } else if (data.type === 'call-ended') {
                if (window.showToast) {
                    window.showToast('تم إنهاء المكالمة من قبل الطبيب', 'info');
                }
                setTimeout(cleanupAndExit, 1200);
            }
        }

        // Poll persisted signaling messages so setup does not require Reverb.
        async function pollSignals() {
            if (pollingSignals || !config.pollUrl || isCleaningUp) return;
            pollingSignals = true;
            try {
                const url = `${config.pollUrl}${config.pollUrl.includes('?') ? '&' : '?'}after_id=${lastSignalId}`;
                const response = await fetch(url, { headers: authHeaders(), credentials: 'same-origin' });
                const result = await response.json();
                if (response.ok && result.success) {
                    for (const signal of (result.data || [])) {
                        lastSignalId = Math.max(lastSignalId, Number(signal.id) || 0);
                        if (signal.sender_type !== config.userRole) await handleSignal(signal);
                    }
                }
            } catch (error) {
                console.warn('Signal polling error:', error);
            } finally {
                pollingSignals = false;
                if (!isCleaningUp) setTimeout(pollSignals, 900);
            }
        }

        async function makeOffer() {
            if (offerStarted) return;
            offerStarted = true;
            const pc = createPeerConnection();
            try {
                const offer = await pc.createOffer();
                await pc.setLocalDescription(offer);
                await sendSignal('offer', { sdp: normalizeSessionDescription(pc.localDescription) });
                if (config.callId) {
                    fetch(config.startUrl, { method: 'POST', headers: authHeaders(true), credentials: 'same-origin' });
                }
            } catch (err) {
                console.error('Error creating offer:', err);
            }
        }

        // 🌟 7. عداد مدة المكالمة المباشرة
        function startCallTimer() {
            if (callTimerInterval) return;
            callTimerInterval = setInterval(() => {
                callSeconds++;
                const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
                const secs = String(callSeconds % 60).padStart(2, '0');
                if (callDurationDisplay) {
                    callDurationDisplay.textContent = `${mins}:${secs} • اتصال مشفر (P2P)`;
                }
            }, 1000);
        }


        // 🌟 8. التنظيف والإنهاء
        async function cleanupAndExit() {
            if (isCleaningUp) return;
            isCleaningUp = true;
            if (callTimerInterval) clearInterval(callTimerInterval);
            if (localStream) {
                localStream.getTracks().forEach(t => t.stop());
                localStream = null;
            }
            if (localVideo) {
                localVideo.pause();
                localVideo.srcObject = null;
            }
            if (peerConnection) {
                peerConnection.close();
                peerConnection = null;
            }
            if (config.callId) {
                try {
                    await fetch(config.endUrl, {
                        method: 'POST',
                        headers: authHeaders(true),
                        credentials: 'same-origin'
                    });
                } catch (e) {}
            }
            if (window.showToast) {
                window.showToast('تم إنهاء المكالمة بنجاح', 'success');
            }
            setTimeout(() => {
                window.location.href = config.exitUrl;
            }, 500);
        }

        // لا نسمح للتطبيق بالاحتفاظ بالمايك أو الكاميرا بعد إخفاء شاشة المكالمة.
        function releaseLocalMedia() {
            if (localStream) {
                localStream.getTracks().forEach(track => {
                    track.enabled = false;
                    track.stop();
                });
                localStream = null;
            }
            if (localVideo) {
                localVideo.pause();
                localVideo.srcObject = null;
            }
        }

        function releaseMediaOnAppExit() {
            releaseLocalMedia();
            if (peerConnection) {
                peerConnection.getSenders().forEach(sender => sender.track?.stop());
                peerConnection.close();
                peerConnection = null;
            }
        }

        document.addEventListener("visibilitychange", () => {
            if (document.visibilityState === "hidden") {
                releaseMediaOnAppExit();
            }
        });
        window.addEventListener("pagehide", releaseMediaOnAppExit);
        window.addEventListener("beforeunload", releaseMediaOnAppExit);

        // 🌟 9. تفاعلات الأزرار السفلية
        if (toggleMicBtn) {
            toggleMicBtn.addEventListener('click', () => {
                isMicMuted = !isMicMuted;
                if (localStream) {
                    localStream.getAudioTracks().forEach(track => {
                        track.enabled = !isMicMuted;
                    });
                }
                if (micIcon) micIcon.textContent = isMicMuted ? 'mic_off' : 'mic';
                toggleMicBtn.classList.toggle('bg-rose-600/80', isMicMuted);
                toggleMicBtn.classList.toggle('border-rose-500/50', isMicMuted);
                toggleMicBtn.classList.toggle('bg-white/10', !isMicMuted);
                if (localMicIndicator) {
                    localMicIndicator.classList.toggle('hidden', !isMicMuted);
                    localMicIndicator.classList.toggle('flex', isMicMuted);
                }
                if (window.showToast) {
                    window.showToast(isMicMuted ? 'تم كتم المايكروفون' : 'تم تشغيل المايكروفون', 'info');
                }
            });
        }

        if (toggleCamBtn) {
            toggleCamBtn.addEventListener('click', () => {
                isCamOff = !isCamOff;
                if (localStream) {
                    localStream.getVideoTracks().forEach(track => {
                        track.enabled = !isCamOff;
                    });
                }
                if (camIcon) camIcon.textContent = isCamOff ? 'videocam_off' : 'videocam';
                toggleCamBtn.classList.toggle('bg-rose-600/80', isCamOff);
                toggleCamBtn.classList.toggle('border-rose-500/50', isCamOff);
                toggleCamBtn.classList.toggle('bg-white/10', !isCamOff);
                if (localVideo) localVideo.style.opacity = isCamOff ? '0' : '1';
                if (localAvatarFallback) {
                    localAvatarFallback.classList.toggle('opacity-0', !isCamOff);
                }
                if (localCamIndicator) {
                    localCamIndicator.classList.toggle('hidden', !isCamOff);
                    localCamIndicator.classList.toggle('flex', isCamOff);
                }
                if (window.showToast) {
                    window.showToast(isCamOff ? 'تم إيقاف الكاميرا' : 'تم تشغيل الكاميرا', 'info');
                }
            });
        }

        if (flipCamBtn) {
            flipCamBtn.addEventListener('click', async () => {
                currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
                if (localVideo) {
                    localVideo.classList.toggle('scale-x-[-1]', currentFacingMode === 'user');
                }
                await startLocalStream();
                if (peerConnection && localStream) {
                    const videoTrack = localStream.getVideoTracks()[0];
                    const sender = peerConnection.getSenders().find(s => s.track && s.track.kind === 'video');
                    if (sender && videoTrack) {
                        sender.replaceTrack(videoTrack);
                    }
                }
                if (window.showToast) {
                    window.showToast('تم تبديل اتجاه الكاميرا', 'info');
                }
            });
        }

        // لا نطلب أذونات الكاميرا ولا نشغل أي stream قبل التحقق من موعد وغرفة حقيقية.
        if (!config.authorized || !config.roomId) {
            showAccessError('لا توجد مكالمة فيديو مرتبطة بموعد مؤكد.');
            return;
        }

        // Validate the authorized appointment before requesting any device permission.
        bootstrapCall().then(async ready => {
            if (!ready) return;
            const mediaReady = await startLocalStream();
            if (!mediaReady) return;
            const pc = createPeerConnection();
            pollSignals();
            if (config.offerCreator) makeOffer();
        });
    });
    </script>
</x-mobile.layout>
