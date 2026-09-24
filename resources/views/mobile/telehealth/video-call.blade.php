<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>استشارة فيديو مباشرة - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white" id="videoCallContainer">
        
        <!-- 🔹 1. كانفاس الفيديو المركزي وطبقة الانتظار -->
        <x-mobile.telehealth.video.waiting-canvas 
            :doctorName="$data['doctor_name'] ?? 'د. أحمد خليل'"
            :specialty="$data['specialty'] ?? 'استشاري أمراض القلب والقسطرة'"
            :doctorAvatar="$data['doctor_avatar'] ?? asset('images/default-doctor.svg')"
        />

        <!-- 🔹 2. الهيدر العلوي ونافذة الكاميرا المصغرة (PiP) -->
        <x-mobile.telehealth.video.video-header 
            :doctorName="$data['doctor_name'] ?? 'د. أحمد خليل'"
            :backUrl="route('mobile.telehealth.chat')"
            :patientAvatar="$data['patient_avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80'"
        />

        <!-- 🔹 3. شريط تنبيه الأذونات عند الحاجة -->
        <div id="permissionAlert" class="hidden relative z-20 mx-4 p-3 rounded-2xl bg-rose-600/90 text-white text-xs flex items-center gap-2 border border-rose-500/30 shadow-lg">
            <span class="material-symbols-outlined text-lg shrink-0">warning</span>
            <span id="permissionAlertMsg">يرجى السماح بالوصول إلى الكاميرا والمايكروفون لبدء المكالمة.</span>
        </div>

        <!-- 🔹 4. لوحة أزرار التحكم السفلية العائمة -->
        <x-mobile.telehealth.video.call-controls 
            :chatUrl="route('mobile.telehealth.chat')"
        />

        <!-- 🔹 5. نافذة تأكيد إنهاء المكالمة السفلية المحتواة داخل إطار الهاتف -->
        <x-mobile.telehealth.video.end-call-modal />

    </div>

    <!-- 🔹 6. محرك التفاعل والاتصال WebRTC & UI Engine -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const config = {
            callId: {{ (int) ($data['call_id'] ?? 0) }},
            roomId: '{{ $data['room_id'] ?? 'demo' }}',
            userRole: '{{ $data['user_role'] ?? 'patient' }}',
            iceServers: @json($data['ice_servers'] ?? [['urls' => 'stun:stun.l.google.com:19302']]),
            token: '{{ $data['call_token'] ?? '' }}',
            signalUrl: '{{ url('/api/v1/video-calls/' . ($data['call_id'] ?? 0) . '/signal') }}',
            startUrl: '{{ url('/api/v1/video-calls/' . ($data['call_id'] ?? 0) . '/start') }}',
            endUrl: '{{ url('/api/v1/video-calls/' . ($data['call_id'] ?? 0) . '/end') }}',
            exitUrl: '{{ route('mobile.telehealth.chat') }}'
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
        const permissionAlert = document.getElementById('permissionAlert');
        const permissionAlertMsg = document.getElementById('permissionAlertMsg');

        // عناصر مودال إنهاء المكالمة
        const endCallWrapper = document.getElementById('end-call-modal-wrapper');
        const endCallBackdrop = document.getElementById('end-call-backdrop');
        const endCallSheet = document.getElementById('end-call-sheet');
        const btnConfirmEnd = document.getElementById('btn-confirm-end-call');

        let localStream = null;
        let peerConnection = null;
        let currentFacingMode = 'user';
        let callTimerInterval = null;
        let callSeconds = 0;
        let isMicMuted = false;
        let isCamOff = false;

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
                sendSignal('call-ended', { ended_by: config.userRole });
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
                    video: {
                        facingMode: currentFacingMode,
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
                if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                    localStream = await navigator.mediaDevices.getUserMedia(constraints);
                    if (localVideo) localVideo.srcObject = localStream;
                }
                if (permissionAlert) permissionAlert.classList.add('hidden');
                return true;
            } catch (err) {
                console.warn('Camera/Mic access info:', err);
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
                await fetch(config.signalUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ type, payload })
                });
            } catch (err) {
                console.warn('Signaling dispatch error:', err);
            }
        }

        // 🌟 5. معالجة الإشارات المستلمة
        async function handleSignal(data) {
            const pc = createPeerConnection();

            if (data.type === 'offer') {
                try {
                    await pc.setRemoteDescription(new RTCSessionDescription(data.payload.sdp));
                    const answer = await pc.createAnswer();
                    await pc.setLocalDescription(answer);
                    await sendSignal('answer', { sdp: pc.localDescription });
                } catch (err) {
                    console.error('Error handling offer:', err);
                }
            } else if (data.type === 'answer') {
                try {
                    await pc.setRemoteDescription(new RTCSessionDescription(data.payload.sdp));
                } catch (err) {
                    console.error('Error handling answer:', err);
                }
            } else if (data.type === 'ice-candidate') {
                try {
                    if (data.payload.candidate) {
                        await pc.addIceCandidate(new RTCIceCandidate(data.payload.candidate));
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

        // 🌟 6. الربط مع قنوات Reverb
        function connectSignalingChannel() {
            if (typeof window.Echo === 'undefined') {
                setTimeout(connectSignalingChannel, 600);
                return;
            }

            const channelName = 'video-call.' + config.roomId;
            window.Echo.join(channelName)
                .here((users) => {
                    if (users.length > 1) {
                        makeOffer();
                    }
                })
                .joining((user) => {
                    makeOffer();
                })
                .leaving((user) => {
                    if (connectionStatusText) connectionStatusText.textContent = 'غادر الطرف الآخر المكالمة';
                })
                .listen('.signal', (event) => {
                    if (event.senderType !== config.userRole) {
                        handleSignal(event);
                    }
                });
        }

        async function makeOffer() {
            const pc = createPeerConnection();
            try {
                const offer = await pc.createOffer();
                await pc.setLocalDescription(offer);
                await sendSignal('offer', { sdp: pc.localDescription });
                if (config.callId) {
                    fetch(config.startUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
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

        // بدء العداد فورياً للمعاينة التفاعلية
        startCallTimer();

        // 🌟 8. التنظيف والإنهاء
        async function cleanupAndExit() {
            if (callTimerInterval) clearInterval(callTimerInterval);
            if (localStream) {
                localStream.getTracks().forEach(t => t.stop());
            }
            if (peerConnection) {
                peerConnection.close();
            }
            if (config.callId) {
                try {
                    await fetch(config.endUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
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

        // البدء عند التحميل
        startLocalStream().then(ok => {
            connectSignalingChannel();
        });
    });
    </script>
</x-mobile.layout>
