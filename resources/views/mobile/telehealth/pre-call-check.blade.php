<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.telehealth.pre_call.title', ['doctor' => $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="pre-call-root" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="auth('staff')->check() ? route('mobile.doctor-admin.video-calls') : route('mobile.telehealth.chat')" 
                :title="__('mobile.telehealth.pre_call.header')" 
                :subtitle="__('mobile.telehealth.pre_call.subtitle')" 
                :showMenu="false" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-4 text-start">
            
            <!-- نافذة معاينة الكاميرا التفاعلية -->
            <x-mobile.telehealth.pre-call.camera-preview-box 
                :doctorName="$data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')"
                :appointmentTime="$data['appointment_time'] ?? null"
            />

            <!-- قائمة الفحص الذاتي للتجهيزات الفنية -->
            <x-mobile.telehealth.pre-call.equipment-checklist 
                :checklist="$data['checklist'] ?? []" 
            />

        </div>

        <!-- 🔹 3. Pinned Bottom Action Dock -->
        <div class="shrink-0 p-4 pt-2.5 pb-5 bg-clinic-bg/95 backdrop-blur-md border-t border-clinic-border/60 z-30 shadow-lg">
            <x-mobile.telehealth.pre-call.pre-call-dock 
                :videoCallUrl="$data['video_call_url'] ?? route('mobile.telehealth.video-call')"
                :audioCallUrl="$data['audio_call_url'] ?? route('mobile.telehealth.audio-call')"
            />
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}" data-page-script>
        (function() {
            // عناصر التحكم في الكاميرا والمايك
            const btnToggleCam = document.getElementById('btn-toggle-cam-preview');
            const btnToggleMic = document.getElementById('btn-toggle-mic-preview');
            const btnFlipCam = document.getElementById('btn-flip-cam-preview');
            const btnRecheck = document.getElementById('btn-recheck-equipment');

            const cameraFeedImg = document.getElementById('camera-feed-img');
            const cameraOffOverlay = document.getElementById('camera-off-overlay');
            const cameraDirectionLabel = document.getElementById('camera-direction-label');
            
            const micIndicator = document.getElementById('mic-live-indicator');
            const micStatusIcon = document.getElementById('mic-status-icon');
            const micStatusText = document.getElementById('mic-status-text');
            const audioWaveBars = document.getElementById('audio-wave-bars');

            // عناصر قائمة الفحص للمزامنة اللحظية
            const camStatusDesc = document.getElementById('cam-status-desc');
            const camStatusIcon = document.getElementById('cam-status-icon');
            const camStatusBadge = document.getElementById('cam-status-badge');

            const micStatusDesc = document.getElementById('mic-status-desc');
            const micStatusIconCh = document.getElementById('mic-status-icon');
            const micStatusBadge = document.getElementById('mic-status-badge');

            const PRE_CALL_I18N = {
                camReady: @json(__('mobile.telehealth.pre_call.cam_ready_desc')),
                camPaused: @json(__('mobile.telehealth.pre_call.cam_paused_desc')),
                micActive: @json(__('mobile.telehealth.pre_call.mic_active')),
                micClear: @json(__('mobile.telehealth.pre_call.mic_clear_desc')),
                micMuted: @json(__('mobile.telehealth.pre_call.mic_muted')),
                micMutedDesc: @json(__('mobile.telehealth.pre_call.mic_muted_desc')),
                frontCam: @json(__('mobile.telehealth.pre_call.front_cam_hd')),
                backCam: @json(__('mobile.telehealth.pre_call.back_cam_hd')),
                recheckOk: @json(__('mobile.telehealth.pre_call.recheck_success_toast')),
            };

            let isCameraOn = true;
            let isMicOn = true;
            let isFrontCamera = true;

            // 1. تبديل تشغيل/إيقاف الكاميرا
            btnToggleCam?.addEventListener('click', function() {
                isCameraOn = !isCameraOn;
                const camIcon = this.querySelector('.material-symbols-outlined');

                if (isCameraOn) {
                    cameraOffOverlay?.classList.add('hidden');
                    camIcon.textContent = 'videocam';
                    this.classList.remove('bg-rose-600', 'text-white');
                    this.classList.add('bg-black/65', 'text-white');
                    
                    // مزامنة حالة الكاميرا في القائمة
                    if (camStatusDesc) camStatusDesc.textContent = PRE_CALL_I18N.camReady;
                    if (camStatusIcon) {
                        camStatusIcon.textContent = 'check_circle';
                        camStatusIcon.className = 'material-symbols-outlined text-[20px] text-emerald-500';
                    }
                    if (camStatusBadge) {
                        camStatusBadge.className = 'w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20';
                    }
                } else {
                    cameraOffOverlay?.classList.remove('hidden');
                    camIcon.textContent = 'videocam_off';
                    this.classList.remove('bg-black/65');
                    this.classList.add('bg-rose-600', 'text-white');
                    
                    // مزامنة حالة الكاميرا في القائمة
                    if (camStatusDesc) camStatusDesc.textContent = PRE_CALL_I18N.camPaused;
                    if (camStatusIcon) {
                        camStatusIcon.textContent = 'pause_circle';
                        camStatusIcon.className = 'material-symbols-outlined text-[20px] text-amber-500';
                    }
                    if (camStatusBadge) {
                        camStatusBadge.className = 'w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20';
                    }
                }
            });

            // 2. كتم / تشغيل الميكروفون
            btnToggleMic?.addEventListener('click', function() {
                isMicOn = !isMicOn;
                const micIcon = this.querySelector('.material-symbols-outlined');

                if (isMicOn) {
                    micIcon.textContent = 'mic';
                    this.classList.remove('bg-rose-600', 'text-white');
                    this.classList.add('bg-black/65', 'text-white');
                    
                    if (micStatusIcon) micStatusIcon.textContent = 'mic';
                    if (micStatusText) micStatusText.textContent = PRE_CALL_I18N.micActive;
                    if (audioWaveBars) audioWaveBars.classList.remove('opacity-20');

                    // مزامنة حالة المايك في القائمة
                    if (micStatusDesc) micStatusDesc.textContent = PRE_CALL_I18N.micClear;
                    if (micStatusIconCh) {
                        micStatusIconCh.textContent = 'check_circle';
                        micStatusIconCh.className = 'material-symbols-outlined text-[20px] text-emerald-500';
                    }
                    if (micStatusBadge) {
                        micStatusBadge.className = 'w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20';
                    }
                } else {
                    micIcon.textContent = 'mic_off';
                    this.classList.remove('bg-black/65');
                    this.classList.add('bg-rose-600', 'text-white');
                    
                    if (micStatusIcon) micStatusIcon.textContent = 'mic_off';
                    if (micStatusText) micStatusText.textContent = PRE_CALL_I18N.micMuted;
                    if (audioWaveBars) audioWaveBars.classList.add('opacity-20');

                    // مزامنة حالة المايك في القائمة
                    if (micStatusDesc) micStatusDesc.textContent = PRE_CALL_I18N.micMutedDesc;
                    if (micStatusIconCh) {
                        micStatusIconCh.textContent = 'pause_circle';
                        micStatusIconCh.className = 'material-symbols-outlined text-[20px] text-amber-500';
                    }
                    if (micStatusBadge) {
                        micStatusBadge.className = 'w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20';
                    }
                }
            });

            // 3. قلب الكاميرا (أمامية/خلفية)
            btnFlipCam?.addEventListener('click', function() {
                isFrontCamera = !isFrontCamera;
                if (cameraFeedImg) {
                    cameraFeedImg.classList.toggle('-scale-x-100');
                }
                if (cameraDirectionLabel) {
                    cameraDirectionLabel.textContent = isFrontCamera 
                        ? PRE_CALL_I18N.frontCam 
                        : PRE_CALL_I18N.backCam;
                }
            });

            // 4. إعادة فحص التجهيزات
            btnRecheck?.addEventListener('click', function() {
                const spinner = document.getElementById('recheck-spinner-icon');
                if (spinner) {
                    spinner.classList.add('rotate-180');
                    setTimeout(() => spinner.classList.remove('rotate-180'), 600);
                }

                // عرض إشعار سريع بنجاح الفحص
                const toast = document.createElement('div');
                toast.className = 'fixed top-20 left-1/2 -translate-x-1/2 bg-slate-900 text-white border border-emerald-500/40 px-4 py-2 rounded-2xl shadow-2xl text-xs font-bold z-50 transition-all duration-300 transform opacity-0 -translate-y-2 flex items-center gap-2';
                const iconSpan = document.createElement('span');
                iconSpan.className = 'material-symbols-outlined text-[16px] text-emerald-400';
                iconSpan.textContent = 'verified';
                const msgSpan = document.createElement('span');
                msgSpan.textContent = PRE_CALL_I18N.recheckOk;
                toast.append(iconSpan, msgSpan);
                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.classList.remove('opacity-0', '-translate-y-2');
                    toast.classList.add('opacity-100', 'translate-y-0');
                }, 10);

                setTimeout(() => {
                    toast.classList.remove('opacity-100', 'translate-y-0');
                    toast.classList.add('opacity-0', '-translate-y-2');
                    setTimeout(() => toast.remove(), 300);
                }, 2500);
            });

        })();
    </script>
    @endpush

</x-mobile.layout>
