<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>{{ !empty($data['audio_only']) ? __('mobile.telehealth.video.title_audio') : __('mobile.telehealth.video.title_video') }} - {{ $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white" id="videoCallContainer" data-audio-only="{{ !empty($data['audio_only']) ? 'true' : 'false' }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        
        @if(($data['authorized'] ?? false) && !empty($data['room_id']))
            <!-- 🔹 شريط تنبيه الأذونات عند الحاجة (أعلى الشاشة أسفل الهيدر) -->
            <div id="permissionAlert" class="hidden absolute top-20 inset-x-4 z-50 p-3 rounded-2xl bg-rose-600/95 backdrop-blur-md text-white text-xs flex items-center gap-2 border border-rose-500/30 shadow-xl transition-all">
                <span class="material-symbols-outlined text-lg shrink-0">warning</span>
                <span id="permissionAlertMsg">{{ __('mobile.telehealth.video.camera_perm_prompt') }}</span>
            </div>

            <!-- ========================================================================= -->
            <!-- 🌟 Google Meet Pre-Call Lobby Screen (غرفة التجهيز والمعاينة قبل الانضمام) -->
            <!-- ========================================================================= -->
            <div id="meet-lobby-screen" 
                 class="absolute inset-0 z-30 bg-slate-950 flex flex-col justify-between px-4 pb-[max(3.5rem,calc(env(safe-area-inset-bottom)+3rem))] overflow-y-auto hide-scrollbar select-none"
                 style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
                
                <!-- 1. Lobby Top Navigation Header -->
                <div class="shrink-0 flex items-center justify-between w-full">
                    <a href="{{ $data['back_url'] ?? route('mobile.telehealth.chat') }}" 
                       id="lobbyBackBtn"
                       class="w-10 h-10 rounded-full bg-slate-900/90 hover:bg-slate-800 border border-white/10 flex items-center justify-center text-white transition-all active:scale-95 shadow-md"
                       title="{{ __('mobile.common.back') }}">
                        <span class="material-symbols-outlined text-[20px] ltr:rotate-180">arrow_forward</span>
                    </a>
                    <div class="text-center">
                        <h2 class="text-sm font-black text-white leading-tight">{{ __('mobile.telehealth.video.lobby_heading') }}</h2>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 mt-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/25 text-[10px] font-bold text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>{{ __('mobile.telehealth.video.room_ready') }}</span>
                        </div>
                    </div>
                    <div class="w-10"></div>
                </div>

                <!-- 2. Central Section (Camera Preview + Controls + Doctor Info) -->
                <div class="flex-1 min-h-0 flex flex-col items-center justify-center py-2 space-y-3.5 w-full max-w-[340px] sm:max-w-sm mx-auto">
                    
                    <!-- نافذة المعاينة المباشرة على نمط Google Meet الدائري الناعم -->
                    <div class="relative w-full aspect-[4/4.8] max-h-[38vh] rounded-[28px] overflow-hidden bg-slate-900 border border-white/15 shadow-2xl flex items-center justify-center" id="lobbyCameraBox">
                        <!-- فيديو المعاينة المباشر للمريض (مخفي افتراضياً حتى تشغيل الكاميرا) -->
                        <video id="lobbyPreviewVideo" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1] transition-opacity duration-300 opacity-0"></video>
                        
                        <!-- واجهة صورة الشخص البديلة عند إغلاق الكاميرا افتراضياً (Google Meet Avatar) -->
                        <div id="lobbyAvatarFallback" class="absolute inset-0 bg-gradient-to-b from-slate-900 via-slate-950 to-slate-900 flex items-center justify-center opacity-100 pointer-events-auto transition-all duration-300">
                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-gradient-to-tr from-teal-600 to-clinic-primary p-1 shadow-2xl flex items-center justify-center">
                                @if(!empty($data['patient_avatar']) && !str_contains($data['patient_avatar'], 'default-avatar'))
                                    <img src="{{ $data['patient_avatar'] }}" alt="{{ $data['patient_name'] ?? __('mobile.telehealth.video.you') }}" class="w-full h-full rounded-full object-cover">
                                @else
                                    <div class="w-full h-full rounded-full bg-slate-800 flex items-center justify-center text-white font-black text-2xl sm:text-3xl shadow-inner select-none">
                                        {{ mb_substr($data['patient_name'] ?? __('mobile.telehealth.video.you'), 0, 1) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- شارة الهوية العلوية داخل المعاينة -->
                        <div class="absolute top-3 end-3 bg-black/60 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/10 text-[10px] font-bold text-white/90 flex items-center gap-1.5 shadow-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            <span>{{ $data['patient_name'] ?? __('mobile.telehealth.video.you') }}</span>
                        </div>
                    </div>

                    <!-- 3. أزرار التحكم الثلاثة المدمجة أسفل الكاميرا على نمط Google Meet (مغلقة افتراضياً) -->
                    <div class="flex items-center justify-center gap-4 pt-1">
                        <!-- زر المايك (مكتوم افتراضياً) -->
                        <button type="button" 
                                id="lobbyToggleMicBtn" 
                                class="w-14 h-14 min-w-[56px] min-h-[56px] rounded-full p-3 bg-rose-600 hover:bg-rose-500 text-white flex items-center justify-center shadow-lg border border-rose-500/50 shadow-rose-600/30 active:scale-90 transition-all cursor-pointer"
                                title="{{ __('mobile.telehealth.pre_call.toggle_mic_title') }}">
                            <span class="material-symbols-outlined text-[24px]" id="lobbyMicIcon">mic_off</span>
                        </button>

                        <!-- زر الكاميرا (مغلقة افتراضياً) -->
                        <button type="button" 
                                id="lobbyToggleCamBtn" 
                                class="w-14 h-14 min-w-[56px] min-h-[56px] rounded-full p-3 bg-rose-600 hover:bg-rose-500 text-white flex items-center justify-center shadow-lg border border-rose-500/50 shadow-rose-600/30 active:scale-90 transition-all cursor-pointer"
                                title="{{ __('mobile.telehealth.pre_call.toggle_cam_title') }}">
                            <span class="material-symbols-outlined text-[24px]" id="lobbyCamIcon">videocam_off</span>
                        </button>

                        <!-- زر تبديل الكاميرا (الأمامية / الخلفية) -->
                        <button type="button" 
                                id="lobbyFlipCamBtn" 
                                class="w-14 h-14 min-w-[56px] min-h-[56px] rounded-full p-3 bg-slate-800 hover:bg-slate-700 text-white flex items-center justify-center shadow-lg border border-white/15 active:scale-90 transition-all cursor-pointer"
                                title="{{ __('mobile.telehealth.video.switch_camera_title') }}">
                            <span class="material-symbols-outlined text-[24px]">flip_camera_ios</span>
                        </button>
                    </div>

                    <!-- بطاقة الطبيب والاستشارة الطبية بتصميم زجاجي أنيق -->
                    <div class="w-full bg-slate-900/80 backdrop-blur-xl border border-white/10 rounded-2xl p-2.5 px-3 flex items-center gap-3 shadow-lg">
                        <div class="relative shrink-0">
                            <img src="{{ $data['doctor_avatar'] ?? asset('images/default-doctor.svg') }}" 
                                 alt="{{ $data['doctor_name'] ?? __('mobile.telehealth.video.doctor_alt') }}" 
                                 class="w-10 h-10 rounded-full object-cover border-2 border-emerald-400/40 shadow-sm" />
                            <span class="absolute bottom-0 end-0 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-slate-900"></span>
                        </div>
                        <div class="min-w-0 flex-1 text-start">
                            <div class="flex items-center gap-1">
                                <h4 class="text-xs font-black text-white truncate">{{ $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback') }}</h4>
                                <span class="material-symbols-outlined text-[13px] text-emerald-400 fill shrink-0">verified</span>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate">{{ $data['specialty'] ?? __('mobile.telehealth.video.specialty_default') }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-400 text-[10px] font-bold border border-emerald-500/25 shrink-0">
                            {{ __('mobile.telehealth.video.confirmed_badge') }}
                        </span>
                    </div>
                </div>

                <!-- 4. زر الانضمام للمكالمة بتصميم زر صلب وواضح ومرفوع تماماً فوق شريط الهاتف السفلي -->
                <div class="shrink-0 w-full max-w-[340px] sm:max-w-sm mx-auto mb-4 px-2">
                    <button type="button" 
                            id="lobbyJoinBtn" 
                            style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important; box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4), 0 8px 10px -6px rgba(16, 185, 129, 0.3) !important;"
                            class="w-full h-14 rounded-2xl bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] text-white font-black text-sm flex items-center justify-center gap-3 border border-emerald-400/40 transition-all cursor-pointer">
                        <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px] text-white">video_camera_front</span>
                        </div>
                        <span class="text-sm font-black text-white tracking-wide">{{ __('mobile.telehealth.video.join_now_btn') }}</span>
                    </button>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- 🌟 In-Call Active Screen (شاشة المكالمة الحية بعد الانضمام)                 -->
            <!-- ========================================================================= -->
            <!-- 🔹 1. كانفاس الفيديو المركزي وطبقة الانتظار -->
            <x-mobile.telehealth.video.waiting-canvas 
                :doctorName="$data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')"
                :specialty="$data['specialty'] ?? __('mobile.telehealth.specialty_fallback')"
                :doctorAvatar="$data['doctor_avatar'] ?? asset('images/default-doctor.svg')"
                :initialStatusText="$data['status'] ?? __('mobile.telehealth.video.ready_banner_status')"
            />

            <!-- 🔹 2. الهيدر العلوي ونافذة الكاميرا المصغرة (PiP) -->
            <x-mobile.telehealth.video.video-header 
                :doctorName="$data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')"
                :backUrl="$data['back_url'] ?? route('mobile.telehealth.chat')"
                :patientAvatar="$data['patient_avatar'] ?? asset('images/default-avatar.svg')"
            />

            <!-- 🔹 3. لوحة أزرار التحكم السفلية العائمة -->
            <x-mobile.telehealth.video.call-controls
                :chatUrl="$data['back_url'] ?? route('mobile.telehealth.chat')"
            />

        @else
            <!-- ========================================================================= -->
            <!-- 🌟 Telehealth Info & Booking Portal (عند عدم وجود مكالمة نشطة حالياً)      -->
            <!-- ========================================================================= -->
            <div class="h-full flex flex-col justify-between px-4 pb-8 overflow-y-auto hide-scrollbar select-none text-start"
                 style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
                
                <!-- 1. Header Navigation -->
                <div class="shrink-0 flex items-center justify-between w-full">
                    <a href="{{ $data['back_url'] ?? route('mobile.home') }}" 
                       class="w-10 h-10 rounded-full bg-slate-900/90 hover:bg-slate-800 border border-white/10 flex items-center justify-center text-white transition-all active:scale-95 shadow-md"
                       title="{{ __('mobile.common.back') }}">
                        <span class="material-symbols-outlined text-[20px] ltr:rotate-180">arrow_forward</span>
                    </a>
                    <div class="text-center">
                        <h2 class="text-sm font-black text-white leading-tight">{{ __('mobile.telehealth.video.portal_heading') }}</h2>
                        <span class="text-[10px] text-slate-400 font-bold block mt-0.5">{{ $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback') }}</span>
                    </div>
                    <div class="w-10"></div>
                </div>

                <!-- 2. Central Content Card -->
                <div class="flex-1 flex flex-col items-center justify-center py-6 space-y-4 max-w-sm mx-auto w-full">
                    @if(!empty($data['has_upcoming']) && !empty($data['upcoming_data']))
                        <!-- بطاقة الموعد القادم للاستشارة الأونلاين -->
                        <div class="w-full bg-slate-900/90 border border-emerald-500/30 rounded-3xl p-5 space-y-4 shadow-xl backdrop-blur-md">
                            <div class="flex items-center justify-between border-b border-white/10 pb-3">
                                <span class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-400 text-xs font-black border border-emerald-500/25 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                    <span>{{ __('mobile.telehealth.video.upcoming_video_badge') }}</span>
                                </span>
                                <span class="font-mono text-xs text-slate-300 font-bold">#{{ $data['upcoming_data']['booking_code'] }}</span>
                            </div>

                            <div class="flex items-center gap-3">
                                <img src="{{ $data['upcoming_data']['doctor_avatar'] ?? asset('images/default-doctor.svg') }}" 
                                     alt="{{ __('mobile.telehealth.video.doctor_alt') }}" 
                                     class="w-12 h-12 rounded-2xl object-cover border border-white/15" />
                                <div>
                                    <h3 class="text-sm font-black text-white">{{ $data['upcoming_data']['doctor_name'] }}</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ $data['upcoming_data']['specialty'] }}</p>
                                </div>
                            </div>

                            <div class="bg-slate-950/60 rounded-2xl p-3 border border-white/5 space-y-2 text-xs">
                                <div class="flex items-center justify-between text-slate-300">
                                    <span class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-400">calendar_today</span>
                                        <span>{{ __('mobile.telehealth.video.consult_date_label') }}</span>
                                    </span>
                                    <span class="font-bold text-white">{{ $data['upcoming_data']['date'] }}</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-300">
                                    <span class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-400">schedule</span>
                                        <span>{{ __('mobile.telehealth.video.consult_time_label') }}</span>
                                    </span>
                                    <span class="font-bold text-white font-mono">{{ $data['upcoming_data']['time'] }}</span>
                                </div>
                            </div>

                            @if($data['upcoming_data']['is_ready'] && !empty($data['upcoming_data']['room_id']))
                                <a href="{{ route('mobile.telehealth.video-call.room', ['roomId' => $data['upcoming_data']['room_id']]) }}" 
                                   style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;"
                                   class="w-full py-3.5 px-4 rounded-2xl text-white font-black text-xs flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/30 active:scale-98 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[20px]">video_camera_front</span>
                                    <span>{{ __('mobile.telehealth.video.join_consult_now') }}</span>
                                </a>
                            @else
                                <div class="text-center p-2.5 rounded-xl bg-slate-800/60 border border-white/10 text-slate-300 text-[11px] flex items-center justify-center gap-1.5">
                                    <span class="material-symbols-outlined text-amber-400 text-sm">schedule</span>
                                    <span>{{ __('mobile.telehealth.video.auto_open_note') }}</span>
                                </div>
                            @endif
                        </div>
                    @else
                        <!-- بطاقة تعريفية ومحفزة لحجز استشارة أونلاين جديدة -->
                        <div class="relative w-24 h-24 rounded-full bg-gradient-to-tr from-emerald-500/20 to-teal-500/30 border border-emerald-500/30 flex items-center justify-center shadow-xl">
                            <span class="material-symbols-outlined text-4xl text-emerald-400">video_camera_front</span>
                            <span class="absolute -bottom-1 -end-1 w-7 h-7 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center text-white">
                                <span class="material-symbols-outlined text-sm">lock</span>
                            </span>
                        </div>

                        <div class="text-center space-y-1.5">
                            <h3 class="text-base font-black text-white">{{ __('mobile.telehealth.video.feature_title') }}</h3>
                            <p class="text-xs font-bold text-emerald-300">{{ __('mobile.telehealth.specialty_fallback') }}</p>
                            @if(empty($data['video_feature_enabled']))
                                <p class="text-[11px] text-amber-300">{{ __('mobile.telehealth.video.camera_requires_booking') }}</p>
                            @endif
                            <p class="text-xs text-slate-400 max-w-[280px] leading-relaxed mx-auto">
                                {{ __('mobile.telehealth.video.feature_desc') }}
                            </p>
                        </div>

                        <div class="w-full bg-slate-900/60 border border-white/10 rounded-2xl p-3 space-y-2 text-xs">
                            <div class="flex items-center gap-2 text-slate-300 text-[11px]">
                                <span class="material-symbols-outlined text-emerald-400 text-base">verified</span>
                                <span>{{ __('mobile.telehealth.video.benefit_p2p') }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-300 text-[11px]">
                                <span class="material-symbols-outlined text-emerald-400 text-base">receipt_long</span>
                                <span>{{ __('mobile.telehealth.video.benefit_rx') }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-300 text-[11px]">
                                <span class="material-symbols-outlined text-emerald-400 text-base">credit_card</span>
                                <span>{{ __('mobile.telehealth.video.benefit_pay') }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- 3. Bottom Actions -->
                <div class="shrink-0 space-y-2.5 max-w-sm mx-auto w-full">
                    <a href="{{ route('mobile.booking', ['visit_type' => 'online']) }}" 
                       style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;"
                       class="w-full h-13 py-3.5 px-4 rounded-2xl text-white font-black text-xs flex items-center justify-center gap-2 shadow-xl shadow-emerald-600/35 border border-emerald-400/30 active:scale-98 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">calendar_add_on</span>
                        <span>{{ __('mobile.telehealth.video.book_online_btn') }}</span>
                    </a>

                    <a href="{{ route('mobile.appointments') }}" 
                       class="w-full py-3 px-4 rounded-2xl bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white font-bold text-xs flex items-center justify-center gap-1.5 border border-white/10 active:scale-98 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">event_note</span>
                        <span>{{ __('mobile.telehealth.video.view_all_appts_btn') }}</span>
                    </a>
                </div>
            </div>
        @endif

        <!-- 🔹 نافذة تأكيد إنهاء المكالمة السفلية المحتواة داخل إطار الهاتف -->
        <x-mobile.telehealth.video.end-call-modal 
            :userRole="$data['user_role'] ?? null" 
            :doctorName="$data['doctor_name'] ?? null" 
            :isDoctor="auth('staff')->check() || ($data['user_role'] ?? null) === 'doctor'" 
        />

        <!-- 🔹 نافذة ملخص الاستشارة بعد انتهاء الكشف (للمريض) -->
        <x-mobile.telehealth.video.post-call-summary-modal 
            :doctorName="$data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')"
            :doctorAvatar="$data['doctor_avatar'] ?? null"
            :specialty="$data['specialty'] ?? __('mobile.telehealth.specialty_fallback')"
            :userRole="$data['user_role'] ?? 'patient'"
        />

    </div>

    <!-- 🔹 محرك التفاعل والاتصال WebRTC & UI Engine -->
    <script nonce="{{ $cspNonce ?? '' }}">
    // 🌟 استعادة وضع الثيم وأيقونات شريط الحالة المعتمدة للمستخدم عند مغادرة الشاشة
    function restoreThemeOnExit() {
        try {
            var savedMode = localStorage.getItem('myclinic_theme_mode');
            var isDark = savedMode === 'dark';
            if (isDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
            if (window.AndroidBridge && typeof window.AndroidBridge.setStatusBarStyle === 'function') {
                window.AndroidBridge.setStatusBarStyle(isDark ? 'light' : 'dark');
            }
        } catch (e) {}
    }

    // 🌟 ضبط أيقونات شريط الحالة (الشبكة والبطارية والساعة) باللون الأبيض لهذه الشاشة فقط دون لمس ثيم التطبيق
    (function () {
        function enforceWhiteStatusBar() {
            try {
                if (window.AndroidBridge && typeof window.AndroidBridge.setStatusBarStyle === 'function') {
                    window.AndroidBridge.setStatusBarStyle('light');
                }
            } catch (e) {}
        }
        enforceWhiteStatusBar();
        document.addEventListener('DOMContentLoaded', enforceWhiteStatusBar);
        window.addEventListener('load', enforceWhiteStatusBar);
        setTimeout(enforceWhiteStatusBar, 80);
        setTimeout(enforceWhiteStatusBar, 300);
    })();

    document.addEventListener('DOMContentLoaded', function () {
        const config = {
            authorized: @json((bool) ($data['authorized'] ?? false)),
            audioOnly: @json((bool) ($data['audio_only'] ?? false)),
            callId: @json($data['call_id'] ?? 0),
            roomId: @json($data['room_id'] ?? null),
            userRole: @json($data['user_role'] ?? null),
            offerCreator: false,
            iceServers: [],
            bootstrapUrl: @json($data['bootstrap_url'] ?? url('/api/v1/video-calls/bootstrap')),
            signalUrl: null,
            pollUrl: null,
            startUrl: null,
            endUrl: null,
            exitUrl: @json($data['exit_url'] ?? route('mobile.telehealth.chat')),
            // The consultation's booked end, and what happens then: 'continue' or 'end'.
            scheduledEndAt: @json($data['scheduled_end_at'] ?? null),
            onTimeUp: @json($data['on_time_up'] ?? 'continue'),
            extensionMinutes: @json((int) ($data['extension_minutes'] ?? 0)),
            nextBookingFollows: @json((bool) ($data['next_booking_follows'] ?? false))
        };

        // عناصر غرفة التجهيز (Lobby)
        const lobbyScreen = document.getElementById('meet-lobby-screen');
        const lobbyPreviewVideo = document.getElementById('lobbyPreviewVideo');
        const lobbyAvatarFallback = document.getElementById('lobbyAvatarFallback');
        const lobbyToggleMicBtn = document.getElementById('lobbyToggleMicBtn');
        const lobbyMicIcon = document.getElementById('lobbyMicIcon');
        const lobbyToggleCamBtn = document.getElementById('lobbyToggleCamBtn');
        const lobbyCamIcon = document.getElementById('lobbyCamIcon');
        const lobbyFlipCamBtn = document.getElementById('lobbyFlipCamBtn');
        const lobbyJoinBtn = document.getElementById('lobbyJoinBtn');
        const lobbyPreviewMicMutedBadge = document.getElementById('lobbyPreviewMicMutedBadge');

        // عناصر شاشة المكالمة الحية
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

        // عناصر مودال ملخص الاستشارة بعد الانتهاء
        const postCallWrapper = document.getElementById('post-call-summary-modal-wrapper');
        const postCallBackdrop = document.getElementById('post-call-backdrop');
        const postCallSheet = document.getElementById('post-call-sheet');
        const postCallDurationBadge = document.getElementById('post-call-duration-badge');

        window.openPostCallSummaryModal = function () {
            if (postCallDurationBadge) {
                const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
                const secs = String(callSeconds % 60).padStart(2, '0');
                postCallDurationBadge.textContent = `${mins}:${secs}`;
            }
            if (!postCallWrapper || !postCallSheet || !postCallBackdrop) return;
            postCallWrapper.classList.remove('hidden');
            requestAnimationFrame(() => {
                postCallBackdrop.classList.remove('opacity-0');
                postCallSheet.classList.remove('translate-y-full');
            });
        };

        let callStartedNotified = false;
        async function notifyCallStarted() {
            if (callStartedNotified || !config.startUrl) return;
            callStartedNotified = true;
            try {
                await fetch(config.startUrl, {
                    method: 'POST',
                    headers: authHeaders(true),
                    credentials: 'same-origin'
                });
            } catch (err) {
                console.warn('Start call note:', err);
            }
        }

        let localStream = null;
        let peerConnection = null;
        let pendingIceCandidates = [];
        let currentFacingMode = 'user';
        let callTimerInterval = null;
        let callSeconds = 0;
        let isMicMuted = true;
        let isCamOff = true;
        let isAudioAvailable = false;
        let isCleaningUp = false;
        let lastSignalId = 0;
        let offerStarted = false;
        let pollingSignals = false;

        const authHeaders = (includeJson = false) => {
            const headers = { Accept: 'application/json' };
            const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token');
            const clinicId = localStorage.getItem('myclinic_clinic_id');
            if (token) headers.Authorization = `Bearer ${token}`;
            if (clinicId) headers['X-Clinic-ID'] = clinicId;
            if (includeJson) headers['Content-Type'] = 'application/json';
            return headers;
        };

        const VIDEO_I18N = {
            verifyFailed: @json(__('mobile.telehealth.video.verify_failed')),
            cameraUnsupportedApp: @json(__('mobile.telehealth.video.camera_unsupported_app')),
            cameraDeniedSettings: @json(__('mobile.telehealth.video.camera_denied_settings')),
            cameraOpenError: @json(__('mobile.telehealth.video.camera_open_error')),
            joining: @json(__('mobile.telehealth.video.joining')),
            waitingDoctor: @json(__('mobile.telehealth.video.waiting_doctor')),
            connectedHd: @json(__('mobile.telehealth.video.connected_hd')),
            peerDisconnected: @json(__('mobile.telehealth.video.peer_disconnected')),
            signalSaveError: @json(__('mobile.telehealth.video.signal_save_error')),
            p2pEncrypted: @json(__('mobile.telehealth.video.p2p_encrypted')),
            lastMinute: @json(__('mobile.telehealth.video.last_minute')),
            lastMinuteClosing: @json(__('mobile.telehealth.video.last_minute_closing')),
            nextBookingFollows: @json(__('mobile.telehealth.video.next_booking_follows')),
            timeUpEnding: @json(__('mobile.telehealth.video.time_up_ending')),
            timeUpContinue: @json(__('mobile.telehealth.video.time_up_continue')),
            noLinkedVideoCall: @json(__('mobile.telehealth.video.no_linked_video_call')),
        };

        function showAccessError(message) {
            if (permissionAlertMsg) permissionAlertMsg.textContent = message;
            if (permissionAlert) permissionAlert.classList.remove('hidden');
        }

        async function bootstrapCall() {
            if (!config.roomId) {
                return false;
            }

            const separator = config.bootstrapUrl.includes('?') ? '&' : '?';
            const bootstrapUrl = config.bootstrapUrl.includes('room_id=')
                ? config.bootstrapUrl
                : `${config.bootstrapUrl}${separator}room_id=${encodeURIComponent(config.roomId)}`;

            try {
                const response = await fetch(bootstrapUrl, { headers: authHeaders(), credentials: 'same-origin' });
                const result = await response.json();
                if (!response.ok || !result.success || !result.data) throw new Error(result.message || VIDEO_I18N.verifyFailed);
                Object.assign(config, result.data, {
                    authorized: true,
                    userRole: result.data.role,
                    iceServers: Array.isArray(result.data.ice_servers) ? result.data.ice_servers : [],
                    offerCreator: result.data.offer_creator,
                    signalUrl: result.data.signal_url,
                    pollUrl: result.data.poll_url,
                    startUrl: result.data.start_url,
                    endUrl: result.data.end_url,
                });
                return true;
            } catch (error) {
                console.warn('Bootstrap note:', error.message);
                return false;
            }
        }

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

        const btnConfirmEndAndPrescribe = document.getElementById('btn-confirm-end-and-prescribe');
        if (btnConfirmEndAndPrescribe) {
            btnConfirmEndAndPrescribe.addEventListener('click', function () {
                window.closeEndCallModal();
                const callId = config.callId || @json($data['call_id'] ?? 0);
                const prescribeUrl = `{{ route('mobile.doctor-admin.video-calls') }}?prescribe_call_id=${callId}`;
                cleanupAndExit(prescribeUrl);
            });
        }

        if (btnConfirmEnd) {
            btnConfirmEnd.addEventListener('click', function () {
                window.closeEndCallModal();
                cleanupAndExit();
            });
        }

        // 🌟 2. تشغيل وسائط الكاميرا والمايكروفون بمرونة تمنع خطأ "could not start audio source"
        async function startLocalStream() {
            try {
                if (localStream) {
                    localStream.getTracks().forEach(t => t.stop());
                }

                if (!navigator.mediaDevices?.getUserMedia) {
                    showAccessError(VIDEO_I18N.cameraUnsupportedApp);
                    return false;
                }

                const videoConstraints = config.audioOnly ? false : {
                    facingMode: currentFacingMode,
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                };

                // محاولة تشغيل الصوت والفيديو معاً أولاً
                try {
                    localStream = await navigator.mediaDevices.getUserMedia({
                        audio: true,
                        video: videoConstraints
                    });
                    isAudioAvailable = true;
                } catch (audioErr) {
                    console.warn('Audio capture failed, falling back to video only:', audioErr);
                    // في حال رفض نظام أندرويد للميكروفون أو خطأ could not start audio source
                    // نشغل الكاميرا فوراً لضمان عدم توقف المكالمة وبدون إزعاج المستخدم بأي إشعارات
                    try {
                        localStream = await navigator.mediaDevices.getUserMedia({
                            audio: false,
                            video: videoConstraints
                        });
                        isAudioAvailable = false;
                        isMicMuted = true;
                    } catch (vidErr) {
                        console.error('Camera capture also failed:', vidErr);
                        showAccessError(VIDEO_I18N.cameraDeniedSettings);
                        return false;
                    }
                }

                // تطبيق الـ Stream على المعاينة المباشرة في الـ Lobby وفي نافذة الـ PiP
                if (lobbyPreviewVideo && localStream) {
                    lobbyPreviewVideo.srcObject = localStream;
                    lobbyPreviewVideo.style.opacity = isCamOff ? '0' : '1';
                }
                if (localVideo && localStream) {
                    localVideo.srcObject = localStream;
                    localVideo.style.opacity = isCamOff ? '0' : '1';
                }

                // تطبيق حالة الكتم الحالية على الـ Stream
                if (localStream.getAudioTracks().length) {
                    localStream.getAudioTracks().forEach(t => t.enabled = !isMicMuted);
                }
                if (localStream.getVideoTracks().length) {
                    localStream.getVideoTracks().forEach(t => t.enabled = !isCamOff);
                }

                updateMicUiState();
                updateCamUiState();
                return true;
            } catch (err) {
                console.error('Fatal media error:', err);
                showAccessError(VIDEO_I18N.cameraOpenError);
                return false;
            }
        }

        // 🌟 3. تحديث واجهة أزرار المايك والكاميرا في الـ Lobby وشاشة المكالمة بنمط Google Meet
        function updateMicUiState() {
            // أزرار الـ Lobby
            if (lobbyToggleMicBtn) {
                lobbyToggleMicBtn.classList.toggle('bg-rose-600', isMicMuted);
                lobbyToggleMicBtn.classList.toggle('hover:bg-rose-500', isMicMuted);
                lobbyToggleMicBtn.classList.toggle('border-rose-500/50', isMicMuted);
                lobbyToggleMicBtn.classList.toggle('shadow-rose-600/30', isMicMuted);

                lobbyToggleMicBtn.classList.toggle('bg-slate-800', !isMicMuted);
                lobbyToggleMicBtn.classList.toggle('hover:bg-slate-700', !isMicMuted);
                lobbyToggleMicBtn.classList.toggle('border-white/15', !isMicMuted);
            }
            if (lobbyMicIcon) {
                lobbyMicIcon.textContent = isMicMuted ? 'mic_off' : 'mic';
            }
            if (lobbyPreviewMicMutedBadge) {
                lobbyPreviewMicMutedBadge.classList.toggle('hidden', !isMicMuted);
            }

            // أزرار المكالمة الحية
            if (toggleMicBtn) {
                toggleMicBtn.classList.toggle('bg-rose-600/80', isMicMuted);
                toggleMicBtn.classList.toggle('border-rose-500/50', isMicMuted);
                toggleMicBtn.classList.toggle('bg-white/10', !isMicMuted);
            }
            if (micIcon) {
                micIcon.textContent = isMicMuted ? 'mic_off' : 'mic';
            }
            if (localMicIndicator) {
                localMicIndicator.classList.toggle('hidden', !isMicMuted);
                localMicIndicator.classList.toggle('flex', isMicMuted);
            }
        }

        function updateCamUiState() {
            // أزرار الـ Lobby
            if (lobbyToggleCamBtn) {
                lobbyToggleCamBtn.classList.toggle('bg-rose-600', isCamOff);
                lobbyToggleCamBtn.classList.toggle('hover:bg-rose-500', isCamOff);
                lobbyToggleCamBtn.classList.toggle('border-rose-500/50', isCamOff);
                lobbyToggleCamBtn.classList.toggle('shadow-rose-600/30', isCamOff);

                lobbyToggleCamBtn.classList.toggle('bg-slate-800', !isCamOff);
                lobbyToggleCamBtn.classList.toggle('hover:bg-slate-700', !isCamOff);
                lobbyToggleCamBtn.classList.toggle('border-white/15', !isCamOff);
            }
            if (lobbyCamIcon) {
                lobbyCamIcon.textContent = isCamOff ? 'videocam_off' : 'videocam';
            }
            if (lobbyAvatarFallback) {
                lobbyAvatarFallback.style.opacity = isCamOff ? '1' : '0';
                lobbyAvatarFallback.style.pointerEvents = isCamOff ? 'auto' : 'none';
            }
            if (lobbyPreviewVideo) {
                lobbyPreviewVideo.style.opacity = isCamOff ? '0' : '1';
            }

            // أزرار المكالمة الحية
            if (toggleCamBtn) {
                toggleCamBtn.classList.toggle('bg-rose-600/80', isCamOff);
                toggleCamBtn.classList.toggle('border-rose-500/50', isCamOff);
                toggleCamBtn.classList.toggle('bg-white/10', !isCamOff);
            }
            if (camIcon) {
                camIcon.textContent = isCamOff ? 'videocam_off' : 'videocam';
            }
            if (localVideo) {
                localVideo.style.opacity = isCamOff ? '0' : '1';
            }
            if (localAvatarFallback) {
                localAvatarFallback.classList.toggle('opacity-0', !isCamOff);
            }
            if (localCamIndicator) {
                localCamIndicator.classList.toggle('hidden', !isCamOff);
                localCamIndicator.classList.toggle('flex', isCamOff);
            }
        }

        async function toggleMic() {
            isMicMuted = !isMicMuted;

            if (!isMicMuted) {
                if (!localStream) {
                    await startLocalStream();
                } else if (localStream.getAudioTracks().length > 0) {
                    localStream.getAudioTracks().forEach(track => {
                        track.enabled = true;
                    });
                } else {
                    try {
                        const audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        const audioTrack = audioStream.getAudioTracks()[0];
                        if (audioTrack && localStream) {
                            localStream.addTrack(audioTrack);
                            isAudioAvailable = true;
                        }
                    } catch (e) {
                        console.warn('Audio capture not available:', e);
                        isMicMuted = true;
                    }
                }
            } else if (localStream) {
                localStream.getAudioTracks().forEach(track => {
                    track.enabled = false;
                });
            }

            updateMicUiState();
        }

        async function toggleCam() {
            isCamOff = !isCamOff;
            if (!isCamOff) {
                if (!localStream) {
                    await startLocalStream();
                } else if (localStream.getVideoTracks().length > 0) {
                    localStream.getVideoTracks().forEach(track => {
                        track.enabled = true;
                    });
                }
            } else if (localStream) {
                localStream.getVideoTracks().forEach(track => {
                    track.enabled = false;
                });
            }
            updateCamUiState();
        }

        async function flipCam() {
            currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
            if (lobbyPreviewVideo) {
                lobbyPreviewVideo.classList.toggle('scale-x-[-1]', currentFacingMode === 'user');
            }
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
        }

        // ربط أزرار الـ Lobby
        if (lobbyToggleMicBtn) lobbyToggleMicBtn.addEventListener('click', toggleMic);
        if (lobbyToggleCamBtn) lobbyToggleCamBtn.addEventListener('click', toggleCam);
        if (lobbyFlipCamBtn) lobbyFlipCamBtn.addEventListener('click', flipCam);

        // ربط أزرار المكالمة الحية
        if (toggleMicBtn) toggleMicBtn.addEventListener('click', toggleMic);
        if (toggleCamBtn) toggleCamBtn.addEventListener('click', toggleCam);
        if (flipCamBtn) flipCamBtn.addEventListener('click', flipCam);

        // 🌟 4. زر الانضمام للمكالمة على غرار Google Meet
        if (lobbyJoinBtn) {
            lobbyJoinBtn.addEventListener('click', async () => {
                lobbyJoinBtn.disabled = true;
                lobbyJoinBtn.replaceChildren();
                const spinIcon = document.createElement('span');
                spinIcon.className = 'material-symbols-outlined animate-spin text-xl';
                spinIcon.textContent = 'sync';
                const joinLabel = document.createElement('span');
                joinLabel.textContent = VIDEO_I18N.joining;
                lobbyJoinBtn.append(spinIcon, joinLabel);

                // إذا لم نقم بتشغيل الوسائط بعد، نبدأها الآن مع احترام إعدادات المستخدم
                if (!localStream) {
                    await startLocalStream();
                }

                // إخفاء الـ Lobby وإظهار شاشة المكالمة الحية
                if (lobbyScreen) {
                    lobbyScreen.classList.add('transition-opacity', 'duration-300', 'opacity-0');
                    setTimeout(() => {
                        lobbyScreen.classList.add('hidden');
                    }, 300);
                }

                // بدء اتصال WebRTC
                const pc = createPeerConnection();
                // Catch up on earlier signals first, so the doctor's new offer and the answer to it are not skipped.
                await pollSignals();
                if (config.offerCreator) {
                    makeOffer();
                } else if (connectionStatusText) {
                    connectionStatusText.textContent = VIDEO_I18N.waitingDoctor;
                }
            });
        }

        // 🌟 5. إنشاء اتصال الـ WebRTC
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
                    notifyCallStarted();
                }
            };

            peerConnection.onconnectionstatechange = () => {
                if (peerConnection.connectionState === 'connected') {
                    if (connectionStatusText) connectionStatusText.textContent = VIDEO_I18N.connectedHd;
                    notifyCallStarted();
                } else if (peerConnection.connectionState === 'disconnected' || peerConnection.connectionState === 'failed') {
                    if (connectionStatusText) connectionStatusText.textContent = VIDEO_I18N.peerDisconnected;
                }
            };

            return peerConnection;
        }

        // 🌟 6. إرسال إشارات Signaling
        async function sendSignal(type, payload) {
            if (!config.signalUrl) return;
            try {
                const response = await fetch(config.signalUrl, {
                    method: 'POST',
                    headers: authHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify({ type, payload })
                });
                if (!response.ok) throw new Error(VIDEO_I18N.signalSaveError);
            } catch (err) {
                console.warn('Signaling dispatch note:', err);
            }
        }

        // 🌟 7. معالجة الإشارات المستلمة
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

        async function handleSignal(signal) {
            const pc = createPeerConnection();
            try {
                if (signal.type === 'offer') {
                    if (pc.signalingState !== 'stable' || pc.remoteDescription) {
                        // The doctor joined again: answer the new offer on a fresh connection.
                        pc.close();
                        peerConnection = null;
                        pendingIceCandidates = [];
                        return handleSignal(signal);
                    }
                    const normalized = normalizeSessionDescription(signal.payload);
                    await pc.setRemoteDescription(new RTCSessionDescription(normalized));
                    await flushPendingIceCandidates(pc);
                    const answer = await pc.createAnswer();
                    await pc.setLocalDescription(answer);
                    sendSignal('answer', answer);
                } else if (signal.type === 'answer') {
                    if (pc.signalingState !== 'have-local-offer') return;
                    const normalized = normalizeSessionDescription(signal.payload);
                    await pc.setRemoteDescription(new RTCSessionDescription(normalized));
                    await flushPendingIceCandidates(pc);
                } else if (signal.type === 'ice-candidate') {
                    if (pc.remoteDescription && pc.remoteDescription.type) {
                        await pc.addIceCandidate(new RTCIceCandidate(signal.payload.candidate));
                    } else {
                        pendingIceCandidates.push(signal.payload.candidate);
                    }
                } else if (signal.type === 'end-call' || signal.type === 'call-ended') {
                    handleRemoteCallEnded();
                }
            } catch (err) {
                console.warn('Signal processing note:', err);
            }
        }

        async function makeOffer() {
            if (offerStarted) return;
            offerStarted = true;
            const pc = createPeerConnection();
            try {
                const offer = await pc.createOffer();
                await pc.setLocalDescription(offer);
                sendSignal('offer', offer);
            } catch (err) {
                console.warn('Offer generation note:', err);
            }
        }

        async function pollSignals() {
            if (pollingSignals || !config.pollUrl) return;
            pollingSignals = true;

            // Start from what matters now: the doctor ignores earlier tries; the patient starts
            // at the doctor's latest offer (sent before or after the patient joined).
            try {
                const first = await fetch(`${config.pollUrl}?after_id=0`, { headers: authHeaders(), credentials: 'same-origin' });
                const firstResult = await first.json();
                const earlier = firstResult.success && Array.isArray(firstResult.data) ? firstResult.data : [];
                const maxId = earlier.reduce((max, signal) => Math.max(max, signal.id), 0);
                const lastOffer = config.offerCreator ? null
                    : earlier.filter(signal => signal.type === 'offer' && signal.sender_type !== config.userRole).pop();
                lastSignalId = lastOffer ? lastOffer.id - 1 : maxId;
            } catch (err) {
                console.warn('Signal sync note:', err);
            }

            const poll = async () => {
                if (isCleaningUp) return;
                try {
                    const url = `${config.pollUrl}?after_id=${lastSignalId}`;
                    const response = await fetch(url, { headers: authHeaders(), credentials: 'same-origin' });
                    const result = await response.json();
                    if (result.success && Array.isArray(result.data)) {
                        for (const signal of result.data) {
                            if (signal.id > lastSignalId) {
                                lastSignalId = signal.id;
                                // Each side reads only the other side's signals.
                                if (signal.sender_type === config.userRole) continue;
                                await handleSignal(signal);
                            }
                        }
                    }
                } catch (err) {
                    console.warn('Signal poll note:', err);
                } finally {
                    if (!isCleaningUp) {
                        setTimeout(poll, 1500);
                    }
                }
            };

            poll();
        }

        // The consultation's end: a one-minute countdown for both sides, then the clinic's
        // choice. 'end' closes the call; 'continue' gives it the set extra minutes (none when
        // the doctor has a booking right after), then it closes on its own. A call that starts
        // late still gets its last minute.
        let timeUpAt = null;
        let finalEndAt = null;
        let timeUpNoticeShown = false;
        let callClosing = false;
        let timeUpBanner = null;

        function showTimeUpBanner(text, tone) {
            if (!timeUpBanner) {
                timeUpBanner = document.createElement('div');
                timeUpBanner.setAttribute('role', 'status');
                timeUpBanner.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);top:calc(env(safe-area-inset-top,0px) + 6.5rem);z-index:60;padding:.55rem 1rem;border-radius:1rem;font-size:13px;font-weight:900;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.35);max-width:92vw;text-align:center;line-height:1.5;';
                document.body.appendChild(timeUpBanner);
            }
            timeUpBanner.style.background = tone === 'end' ? 'rgba(225,29,72,.92)' : 'rgba(217,119,6,.92)';
            timeUpBanner.textContent = text;
            timeUpBanner.hidden = false;
        }

        function countdownText(ms) {
            return '0:' + String(Math.ceil(ms / 1000)).padStart(2, '0');
        }

        function checkTimeUp() {
            if (!timeUpAt || callClosing) return;
            const now = Date.now();
            const extending = finalEndAt > timeUpAt;

            if (now < timeUpAt) {
                const left = timeUpAt - now;
                if (left > 60000) return;
                let text = (extending ? VIDEO_I18N.lastMinute : VIDEO_I18N.lastMinuteClosing).replace(':time', countdownText(left));
                if (config.nextBookingFollows && config.userRole === 'doctor') {
                    text += ' — ' + VIDEO_I18N.nextBookingFollows;
                }
                showTimeUpBanner(text, extending ? 'continue' : 'end');
                return;
            }

            if (extending && now < finalEndAt) {
                const left = finalEndAt - now;
                if (left <= 60000) {
                    showTimeUpBanner(VIDEO_I18N.lastMinuteClosing.replace(':time', countdownText(left)), 'end');
                } else if (!timeUpNoticeShown) {
                    timeUpNoticeShown = true;
                    showTimeUpBanner(VIDEO_I18N.timeUpContinue.replace(':minutes', String(config.extensionMinutes)), 'continue');
                    setTimeout(() => { if (timeUpBanner && Date.now() < finalEndAt - 60000) timeUpBanner.hidden = true; }, 6000);
                }
                return;
            }

            callClosing = true;
            showTimeUpBanner(VIDEO_I18N.timeUpEnding, 'end');
            setTimeout(() => cleanupAndExit(), 1500);
        }

        function startCallTimer() {
            if (callTimerInterval) return;
            const scheduledEnd = config.scheduledEndAt ? Date.parse(config.scheduledEndAt) : NaN;
            if (!Number.isNaN(scheduledEnd)) {
                timeUpAt = Math.max(scheduledEnd, Date.now() + 60000);
                finalEndAt = timeUpAt + (config.onTimeUp === 'continue' ? Math.max(0, Number(config.extensionMinutes) || 0) * 60000 : 0);
            }
            callTimerInterval = setInterval(() => {
                checkTimeUp();
                callSeconds++;
                const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
                const secs = String(callSeconds % 60).padStart(2, '0');
                if (callDurationDisplay) {
                    callDurationDisplay.textContent = `${mins}:${secs} • ${VIDEO_I18N.p2pEncrypted}`;
                }
            }, 1000);
        }

        async function handleRemoteCallEnded() {
            if (isCleaningUp) return;
            if (callTimerInterval) clearInterval(callTimerInterval);
            releaseLocalMedia();

            if (peerConnection) {
                peerConnection.close();
                peerConnection = null;
            }

            const callId = config.callId || @json($data['call_id'] ?? 0);
            if (config.userRole === 'doctor') {
                const targetUrl = callId 
                    ? `{{ route('mobile.doctor-admin.video-calls') }}?prescribe_call_id=${callId}`
                    : config.exitUrl;
                window.location.href = targetUrl;
            } else {
                window.openPostCallSummaryModal();
            }
        }

        // 🌟 8. التنظيف والإنهاء
        async function cleanupAndExit(destinationUrl = null) {
            if (isCleaningUp) return;
            isCleaningUp = true;

            if (callTimerInterval) clearInterval(callTimerInterval);
            releaseLocalMedia();

            if (peerConnection) {
                try {
                    sendSignal('end-call', {});
                } catch (e) {}
                peerConnection.close();
                peerConnection = null;
            }

            if (config.endUrl) {
                try {
                    await fetch(config.endUrl, {
                        method: 'POST',
                        headers: authHeaders(true),
                        credentials: 'same-origin'
                    });
                } catch (e) {}
            }

            const callId = config.callId || @json($data['call_id'] ?? 0);
            if (config.userRole === 'doctor') {
                const targetUrl = destinationUrl || (callId 
                    ? `{{ route('mobile.doctor-admin.video-calls') }}?prescribe_call_id=${callId}`
                    : config.exitUrl);
                window.location.href = targetUrl;
            } else {
                if (destinationUrl) {
                    window.location.href = destinationUrl;
                } else {
                    window.openPostCallSummaryModal();
                }
            }
        }

        function releaseLocalMedia() {
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
                localStream = null;
            }
            if (lobbyPreviewVideo) {
                lobbyPreviewVideo.pause();
                lobbyPreviewVideo.srcObject = null;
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
        window.addEventListener("pagehide", () => {
            releaseMediaOnAppExit();
            restoreThemeOnExit();
        });
        window.addEventListener("beforeunload", () => {
            releaseMediaOnAppExit();
            restoreThemeOnExit();
        });

        const lobbyBackBtn = document.getElementById('lobbyBackBtn');
        if (lobbyBackBtn) {
            lobbyBackBtn.addEventListener('click', restoreThemeOnExit);
        }

        // إذا لم يكن هناك موعد مؤكد، نتوقف بهدوء
        if (!config.authorized || !config.roomId) {
            if (connectionStatusText) {
                connectionStatusText.textContent = VIDEO_I18N.noLinkedVideoCall;
            }
            return;
        }

        // التحقق من الغرفة وتطبيق الإعدادات الافتراضية للـ Lobby (الكاميرا والمايك مغلقان)
        bootstrapCall().then(async ready => {
            updateMicUiState();
            updateCamUiState();
        });
    });
    </script>
</x-mobile.layout>
