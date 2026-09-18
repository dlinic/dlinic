<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>استشارة فيديو مباشرة - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white" id="videoCallContainer">
        
        <!-- Video Layers -->
        <div class="absolute inset-0 z-0 bg-slate-950 flex items-center justify-center">
            <!-- Remote Video (Peer Stream) -->
            <video id="remoteVideo" autoplay playsinline class="w-full h-full object-cover hidden"></video>

            <!-- Placeholder while waiting for peer -->
            <div id="remotePlaceholder" class="flex flex-col items-center justify-center text-center p-6 space-y-4">
                <div class="relative">
                    <img src="{{ $data['doctor_avatar'] ?? asset('images/default-doctor.svg') }}" 
                         alt="{{ $data['doctor_name'] }}" 
                         class="w-28 h-28 rounded-full object-cover border-4 border-emerald-500/40 shadow-2xl shadow-emerald-500/20" />
                    <span class="absolute bottom-1 right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center">
                        <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                    </span>
                </div>
                <div>
                    <h3 class="text-base font-black text-white">{{ $data['doctor_name'] }}</h3>
                    <p class="text-xs text-slate-400 mt-1">{{ $data['specialty'] ?? 'استشارة طبية مرئية' }}</p>
                </div>
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-xs text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="connectionStatusText">بانتظار انضمام الطرف الآخر للمكالمة...</span>
                </div>
            </div>

            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/80 via-transparent to-slate-950/90 pointer-events-none"></div>
        </div>

        <!-- Top Header Overlay -->
        <div class="relative z-20 p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('mobile.telehealth.chat') }}" class="w-9 h-9 rounded-2xl bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white hover:bg-black/60 transition-all">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </a>
                <div class="text-right">
                    <h3 class="text-xs font-black text-white">{{ $data['doctor_name'] }}</h3>
                    <span class="text-[10px] text-emerald-400 font-mono font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400" id="statusPulseDot"></span>
                        <span id="callDurationDisplay">00:00 • اتصال مشفر (P2P)</span>
                    </span>
                </div>
            </div>

            <!-- Picture-in-Picture Local Video (Self) -->
            <div class="w-24 h-32 rounded-2xl overflow-hidden border-2 border-white/30 shadow-2xl relative bg-slate-900">
                <video id="localVideo" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                <span class="absolute bottom-1 right-1 text-[9px] bg-black/70 text-white px-1.5 py-0.5 rounded font-bold">أنت</span>
                <span id="localMicIndicator" class="absolute top-1 left-1 hidden w-4 h-4 rounded-full bg-rose-600/80 items-center justify-center text-[10px]">
                    <span class="material-symbols-outlined text-[11px]">mic_off</span>
                </span>
            </div>
        </div>

        <!-- Permission / Alert Banner -->
        <div id="permissionAlert" class="hidden relative z-20 mx-4 p-3 rounded-2xl bg-rose-600/90 text-white text-xs flex items-center gap-2">
            <span class="material-symbols-outlined text-lg">warning</span>
            <span id="permissionAlertMsg">يرجى السماح بالوصول إلى الكاميرا والمايكروفون لبدء المكالمة.</span>
        </div>

        <!-- Bottom Controls -->
        <div class="relative z-20 p-6 pb-8 flex flex-col items-center space-y-4">
            <div class="flex items-center justify-center gap-4">
                <!-- Mute / Unmute Mic -->
                <button type="button" id="toggleMicBtn" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 active:scale-95 transition-all" title="كتم/تشغيل المايكروفون">
                    <span class="material-symbols-outlined text-[22px]" id="micIcon">mic</span>
                </button>

                <!-- Toggle Camera -->
                <button type="button" id="toggleCamBtn" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 active:scale-95 transition-all" title="تشغيل/إيقاف الكاميرا">
                    <span class="material-symbols-outlined text-[22px]" id="camIcon">videocam</span>
                </button>

                <!-- End Call Button -->
                <button type="button" id="endCallBtn" class="w-16 h-16 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center shadow-lg shadow-rose-600/40 active:scale-95 transition-all" title="إنهاء المكالمة">
                    <span class="material-symbols-outlined text-[30px]">call_end</span>
                </button>

                <!-- Switch Camera (Mobile) -->
                <button type="button" id="flipCamBtn" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 active:scale-95 transition-all" title="تبديل الكاميرا">
                    <span class="material-symbols-outlined text-[22px]">switch_camera</span>
                </button>

                <!-- Chat shortcut -->
                <a href="{{ route('mobile.telehealth.chat') }}" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 active:scale-95 transition-all" title="فتح المحادثة">
                    <span class="material-symbols-outlined text-[22px]">chat</span>
                </a>
            </div>

            <div class="flex items-center gap-2 text-[10px] text-white/70 font-medium">
                <span class="material-symbols-outlined text-xs text-emerald-400">lock</span>
                <span>مكالمة استشارة طبية مباشرة ومشفرة بدون أي وسيط</span>
            </div>
        </div>

    </div>

    <!-- WebRTC JavaScript Engine -->
    <script>
    (function () {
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

        let localStream = null;
        let peerConnection = null;
        let currentFacingMode = 'user';
        let callTimerInterval = null;
        let callSeconds = 0;
        let isInitiator = false;
        let isMicMuted = false;
        let isCamOff = false;

        // 1. Initialize Local Media Stream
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
                localStream = await navigator.mediaDevices.getUserMedia(constraints);
                localVideo.srcObject = localStream;
                permissionAlert.classList.add('hidden');
                return true;
            } catch (err) {
                console.error('Camera/Mic access error:', err);
                permissionAlertMsg.textContent = 'تعذر الوصول إلى الكاميرا أو المايكروفون. يرجى التأكد من منح الإذن في المتصفح.';
                permissionAlert.classList.remove('hidden');
                return false;
            }
        }

        // 2. Create WebRTC Peer Connection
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
                    remoteVideo.srcObject = event.streams[0];
                    remoteVideo.classList.remove('hidden');
                    remotePlaceholder.classList.add('hidden');
                    startCallTimer();
                }
            };

            peerConnection.onconnectionstatechange = () => {
                console.log('WebRTC Connection State:', peerConnection.connectionState);
                if (peerConnection.connectionState === 'connected') {
                    connectionStatusText.textContent = 'متصل بجودة عالية';
                } else if (peerConnection.connectionState === 'disconnected' || peerConnection.connectionState === 'failed') {
                    connectionStatusText.textContent = 'انقطع الاتصال بالطرف الآخر';
                }
            };

            return peerConnection;
        }

        // 3. Dispatch Signal (Offer, Answer, ICE Candidate)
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

        // 4. Create & Send WebRTC Offer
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

        // 5. Handle Received Signal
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
                alert('تم إنهاء المكالمة من قبل الطرف الآخر.');
                cleanupAndExit();
            }
        }

        // 6. Connect to Laravel Reverb Presence Channel
        function connectSignalingChannel() {
            if (typeof window.Echo === 'undefined') {
                console.warn('Laravel Echo is not loaded. Waiting for Echo...');
                setTimeout(connectSignalingChannel, 500);
                return;
            }

            const channelName = 'video-call.' + config.roomId;
            console.log('Joining Reverb channel: ' + channelName);

            window.Echo.join(channelName)
                .here((users) => {
                    console.log('Users in room:', users);
                    if (users.length > 1) {
                        // More than 1 user in room -> initiate offer
                        makeOffer();
                    }
                })
                .joining((user) => {
                    console.log('User joined room:', user);
                    makeOffer();
                })
                .leaving((user) => {
                    console.log('User left room:', user);
                    connectionStatusText.textContent = 'غادر الطرف الآخر المكالمة';
                })
                .listen('.signal', (event) => {
                    if (event.senderType !== config.userRole) {
                        handleSignal(event);
                    }
                });
        }

        // 7. Call Duration Timer
        function startCallTimer() {
            if (callTimerInterval) return;
            callTimerInterval = setInterval(() => {
                callSeconds++;
                const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
                const secs = String(callSeconds % 60).padStart(2, '0');
                callDurationDisplay.textContent = `${mins}:${secs} • اتصال مباشر HD`;
            }, 1000);
        }

        // 8. Cleanup & Exit Call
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
            window.location.href = config.exitUrl;
        }

        // 9. UI Controls Bindings
        toggleMicBtn.addEventListener('click', () => {
            if (!localStream) return;
            isMicMuted = !isMicMuted;
            localStream.getAudioTracks().forEach(track => {
                track.enabled = !isMicMuted;
            });
            micIcon.textContent = isMicMuted ? 'mic_off' : 'mic';
            toggleMicBtn.classList.toggle('bg-rose-600/80', isMicMuted);
            toggleMicBtn.classList.toggle('bg-white/15', !isMicMuted);
            localMicIndicator.classList.toggle('hidden', !isMicMuted);
            localMicIndicator.classList.toggle('flex', isMicMuted);
        });

        toggleCamBtn.addEventListener('click', () => {
            if (!localStream) return;
            isCamOff = !isCamOff;
            localStream.getVideoTracks().forEach(track => {
                track.enabled = !isCamOff;
            });
            camIcon.textContent = isCamOff ? 'videocam_off' : 'videocam';
            toggleCamBtn.classList.toggle('bg-rose-600/80', isCamOff);
            toggleCamBtn.classList.toggle('bg-white/15', !isCamOff);
            localVideo.style.opacity = isCamOff ? '0' : '1';
        });

        flipCamBtn.addEventListener('click', async () => {
            currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
            localVideo.classList.toggle('scale-x-[-1]', currentFacingMode === 'user');
            await startLocalStream();
            if (peerConnection) {
                const videoTrack = localStream.getVideoTracks()[0];
                const sender = peerConnection.getSenders().find(s => s.track && s.track.kind === 'video');
                if (sender && videoTrack) {
                    sender.replaceTrack(videoTrack);
                }
            }
        });

        endCallBtn.addEventListener('click', () => {
            if (confirm('هل أنت متأكد من رغبتك في إنهاء مكالمة الاستشارة؟')) {
                sendSignal('call-ended', { ended_by: config.userRole });
                cleanupAndExit();
            }
        });

        // Initialize on load
        startLocalStream().then(ok => {
            if (ok) {
                connectSignalingChannel();
            }
        });

    })();
    </script>
</x-mobile.layout>
