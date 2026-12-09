@props([
    'patientName' => null,
    'patientFileNo' => null,
    'patientPhone' => null,
    'patientAvatar' => null,
    'doctorName' => null,
    'activeTab' => 'home',
    'clinic' => null,
])

@php
    if (! $clinic) {
        $clinic = app(\App\Services\Tenancy\TenantManager::class)->getTenant();
    }
    if (! $clinic) {
        $resolvedClinicId = request('clinic_id')
            ?? session('active_clinic_id')
            ?? session(\App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY)
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null)
            ?? (auth('staff')->check() ? auth('staff')->user()?->clinic_id : null);
        if ($resolvedClinicId && is_numeric($resolvedClinicId)) {
            $clinic = \App\Models\Clinic::find((int) $resolvedClinicId);
        }
    }

    if (empty($doctorName)) {
        try {
            $doctorName = $clinic?->doctor_name ?? app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveDoctorName();
        } catch (\Throwable $e) {
            $doctorName = __('mobile.common.treating_doctor');
        }
    }

    $isChatEnabled = $clinic ? $clinic->hasFeature('medical-chat') : true;
    $isTelehealthEnabled = $clinic ? ($clinic->hasFeature('video-consultations') || $clinic->hasVideoConsultationsEnabled()) : true;
    $isStoreEnabled = config('dlinic.store_enabled') && ($clinic ? $clinic->hasFeature('clinic-store') : true);
    $isTrackerEnabled = $clinic ? $clinic->hasFeature('health-tracker') : true;

    // Staff (doctor, secretary, nurse) get the clinic-panel menu, not the patient one:
    // the patient pages would only send them back to sign in.
    $drawerStaff = auth('staff')->check() && auth('staff')->user() instanceof \Modules\Clinic\Models\ClinicStaff
        ? auth('staff')->user()
        : null;
    $staffLinks = [];
    if ($drawerStaff) {
        foreach ([
            ['dashboard', 'dashboard', 'mobile.drawer.staff_home'],
            ['calendar', 'calendar_month', 'mobile.drawer.staff_calendar'],
            ['pending-approvals', 'pending_actions', 'mobile.drawer.staff_pending'],
            ['queue-manager', 'groups', 'mobile.drawer.staff_queue'],
            ['patients', 'personal_injury', 'mobile.drawer.staff_patients'],
            ['chat-inbox', 'chat', 'mobile.drawer.staff_chat'],
            ['qa-management', 'quiz', 'mobile.drawer.staff_qa'],
            ['prescriptions', 'prescriptions', 'mobile.drawer.staff_prescriptions'],
            ['notifications', 'notifications', 'mobile.drawer.staff_notifications'],
            ['settings', 'tune', 'mobile.drawer.staff_settings'],
        ] as [$screen, $icon, $label]) {
            if (\App\Support\DoctorAdminAccess::allows($drawerStaff, 'mobile.doctor-admin.'.$screen)) {
                $staffLinks[] = [
                    'url' => route('mobile.doctor-admin.'.$screen),
                    'icon' => $icon,
                    'label' => __($label),
                    'active' => request()->routeIs('mobile.doctor-admin.'.$screen.'*'),
                ];
            }
        }
    }

    // Resolve authenticated identity dynamically
    if (! $drawerStaff && auth('patient')->check() && auth('patient')->user() instanceof \Modules\Patient\Models\Patient) {
        $authPatient = auth('patient')->user();
        $patientName = $patientName ?: $authPatient->name;
        $patientPhone = $patientPhone ?: $authPatient->phone;
        $pNotes = is_array($authPatient->notes) ? $authPatient->notes : [];
        // Same number the home screen shows; an empty or 0 file_number falls back to the patient id.
        $fileNum = $authPatient->file_number ?: ($pNotes['file_number'] ?? null) ?: (string) $authPatient->id;
        $patientFileNo = $patientFileNo ?: '#' . $fileNum;
        $patientAvatar = $patientAvatar ?: ($pNotes['avatar_url'] ?? asset('images/default-avatar.svg'));
    } elseif ($drawerStaff) {
        $authStaff = $drawerStaff;
        $patientName = $patientName ?: $authStaff->name;
        $patientPhone = $patientPhone ?: ($authStaff->phone ?? '');
        $patientFileNo = $patientFileNo ?: ($authStaff->role?->name ?? __('mobile.common.clinic_staff_role'));
        $patientAvatar = $patientAvatar ?: asset('images/default-doctor.svg');
    } else {
        $patientName = $patientName ?: __('mobile.common.clinic_guest');
        $patientPhone = $patientPhone ?: '';
        $patientFileNo = $patientFileNo ?: __('mobile.common.guest_tag');
        $patientAvatar = $patientAvatar ?: asset('images/default-avatar.svg');
    }

    // Resolve dynamic WhatsApp contact URL
    $rawPhone = $clinic?->whatsapp_number ?? $clinic?->doctor_phone ?? $clinic?->phone ?? '';
    $cleanWaDigits = preg_replace('/[^0-9]/', '', (string) $rawPhone);
    if ($cleanWaDigits !== '' && str_starts_with($cleanWaDigits, '01')) {
        $cleanWaDigits = '2' . $cleanWaDigits;
    }
    $whatsappUrl = $cleanWaDigits ? 'https://wa.me/' . $cleanWaDigits : '#';
@endphp

{{--
    ==============================================================================
    🌟 Unified Patient Side Drawer Component
    Features Logged-in Patient Profile in Header, Full Medical Nav Links, and Workspaces Link
    ==============================================================================
--}}
<div id="side-drawer-container" 
     role="dialog" 
     aria-modal="true" 
     aria-hidden="true" 
     aria-label="{{ __('mobile.drawer.aria_label') }}"
     class="hidden absolute inset-0 z-[60] pointer-events-none transition-all duration-300">
    
    <!-- 1. Backdrop Overlay (Closes drawer on tap) -->
    <div data-drawer-backdrop
         class="absolute inset-0 bg-slate-950/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300 cursor-pointer"></div>

    <!-- 2. Sliding Panel (Direction-Aware Drawer Panel) -->
    <aside data-drawer-panel
           class="absolute top-0 rtl:right-0 ltr:left-0 bottom-0 w-[300px] max-w-[88%] bg-clinic-card text-clinic-text shadow-2xl rtl:border-l ltr:border-r border-clinic-border flex flex-col rtl:translate-x-full ltr:-translate-x-full transition-transform duration-300 ease-out z-10 overflow-hidden">
        
        <div class="p-4 border-b border-clinic-border bg-gradient-to-l from-clinic-primary/[0.06] via-clinic-card to-clinic-card flex items-center justify-between flex-shrink-0">
            <a href="{{ $drawerStaff ? route('mobile.doctor-admin.dashboard') : '/mobile/profile' }}" class="flex items-center gap-3 min-w-0 group" title="{{ __('mobile.drawer.go_to_profile_title') }}">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs">
                        <img alt="{{ $patientName }}" class="w-full h-full object-cover" src="{{ $patientAvatar }}" />
                    </div>
                    <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card" title="{{ __('mobile.home.active_medical_file') }}"></span>
                </div>
                <div class="text-start min-w-0">
                    <div class="flex items-center gap-1">
                        <span class="text-xs font-black text-clinic-text block truncate group-hover:text-clinic-primary transition-colors">{{ $patientName }}</span>
                        <span class="material-symbols-outlined text-[14px] text-clinic-muted group-hover:text-clinic-primary transition-colors rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
                    </div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-extrabold border border-clinic-primary/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                            <span>{{ $drawerStaff ? $patientFileNo : __('mobile.drawer.medical_file_badge', ['number' => $patientFileNo]) }}</span>
                        </span>
                    </div>
                </div>
            </a>

            <button data-drawer-close
                    id="close-drawer-btn"
                    type="button" 
                    title="{{ __('mobile.common.close_menu') }}" 
                    aria-label="{{ __('mobile.common.close_drawer') }}"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary hover:text-white text-clinic-muted border border-clinic-border flex items-center justify-center transition-all active:scale-90 shrink-0 shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
            </button>
        </div>

        <nav aria-label="{{ __('mobile.drawer.nav_aria') }}" class="flex-1 overflow-y-auto p-3 space-y-1.5 text-start font-bold hide-scrollbar">
            @if ($drawerStaff)
                @foreach ($staffLinks as $link)
                    <a href="{{ $link['url'] }}" class="group flex items-center justify-between p-2.5 rounded-2xl {{ $link['active'] ? 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/25 shadow-xs' : 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs' }} transition-all duration-200">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl {{ $link['active'] ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white' }} flex items-center justify-center transition-all shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $link['icon'] }}</span>
                            </div>
                            <span class="text-xs truncate">{{ $link['label'] }}</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
                    </a>
                @endforeach
                @if (app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled())
                    <button type="button" data-open-language-modal class="w-full group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary-light text-clinic-text border border-clinic-border transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">translate</span>
                            </div>
                            <span class="text-xs truncate">{{ __('mobile.common.switch_language') }}</span>
                        </div>
                        <span class="text-[10px] font-black text-clinic-muted shrink-0">{{ app()->getLocale() === 'en' ? 'English' : 'العربية' }}</span>
                    </button>
                @endif
            @else
            <a href="/mobile/home"class="group flex items-center justify-between p-2.5 rounded-2xl {{ $activeTab === 'home' ? 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/25 shadow-xs' : 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs' }} transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'home' ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white' }} flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.home') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] {{ $activeTab === 'home' ? 'text-clinic-primary' : 'text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5' }} transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/profile" class="group flex items-center justify-between p-2.5 rounded-2xl {{ $activeTab === 'profile' ? 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/25 shadow-xs' : 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs' }} transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'profile' ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white' }} flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">clinical_notes</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.my_profile') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/booking" class="group flex items-center justify-between p-2.5 rounded-2xl {{ $activeTab === 'booking' ? 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/25 shadow-xs' : 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs' }} transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'booking' ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white' }} flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_month</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.book_consultation') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/profile/prescriptions" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">prescriptions</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.my_prescriptions') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            @if($isChatEnabled)
            <a href="/mobile/chat" class="group flex items-center justify-between p-2.5 rounded-2xl {{ $activeTab === 'chat' ? 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/25 shadow-xs' : 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs' }} transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'chat' ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white' }} flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">forum</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.medical_chat') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
            @endif

            @if($isTelehealthEnabled)
            <a href="/mobile/telehealth/qa" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">quiz</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.faq_bank') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
            @endif

            @if($isStoreEnabled)
            <a href="/mobile/store" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/15 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">storefront</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.clinic_store') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
            @endif

            <a href="/mobile/reports" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">science</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.lab_tests') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            @if($isTrackerEnabled)
            <a href="/mobile/tracker" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">child_care</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.vitals_tracker') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
            @endif

            <a href="/mobile/nutrition" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">nutrition</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.nutrition_guide') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/branches" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.clinic_branches') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/doctor-profile" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.about_doctor', ['doctor' => $doctorName]) }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/services" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">medical_services</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.clinic_services') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/workspaces" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">hub</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.my_workspaces') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            @php
                $drawerClinicQuery = $clinic?->id ? ['clinic_id' => $clinic->id] : [];
            @endphp

            <div class="pt-2 pb-1 px-1">
                <span class="text-[10px] font-black text-clinic-muted uppercase tracking-wide">{{ __('mobile.info.read_only_badge') }}</span>
            </div>

            <a href="{{ route('mobile.contact-us', $drawerClinicQuery) }}" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/15 group-hover:bg-sky-500 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">contact_support</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.info.contact_title') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="{{ route('mobile.about-us', $drawerClinicQuery) }}" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/15 group-hover:bg-indigo-500 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">info</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.info.about_title') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="{{ route('mobile.terms', $drawerClinicQuery) }}" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 group-hover:bg-clinic-primary group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.info.terms_title') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="{{ route('mobile.refund-policy', $drawerClinicQuery) }}" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/15 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">currency_exchange</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.info.refund_title') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="{{ route('mobile.privacy-policy', $drawerClinicQuery) }}" class="group flex items-center justify-between p-2.5 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:border-clinic-primary/30 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/15 group-hover:bg-emerald-500 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">privacy_tip</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.info.privacy_title') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

            <a href="/mobile/login" class="group flex items-center justify-between p-2.5 rounded-2xl bg-slate-900/5 dark:bg-slate-800/60 hover:bg-clinic-primary-light text-clinic-text border border-slate-200 dark:border-slate-700 shadow-2xs transition-all duration-200">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-slate-800 text-white flex items-center justify-center shrink-0 shadow-2xs">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">badge</span>
                    </div>
                    <span class="text-xs truncate">{{ __('mobile.drawer.staff_portal') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
            @endif

            <a href="/mobile/logout" data-mobile-logout data-no-spa onclick="try { localStorage.removeItem('myclinic_auth_token'); localStorage.removeItem('myclinic_auth_user'); localStorage.removeItem('myclinic_auth_guard'); localStorage.removeItem('active_doctor_id'); localStorage.removeItem('myclinic_selected_doctor_id'); } catch(e){} window.location.href='/mobile/logout'; return false;" class="group flex items-center justify-between p-2.5 rounded-2xl bg-rose-500/5 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/20 shadow-2xs transition-all duration-200 cursor-pointer">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                    </div>
                    <span class="text-xs font-bold truncate">{{ __('mobile.drawer.logout_account') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-rose-400 group-hover:-translate-x-0.5 transition-all shrink-0 rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>

        </nav>

        @if (! $drawerStaff)
        <div class="p-3.5 border-t border-clinic-border bg-clinic-bg-subtle/50 space-y-2 flex-shrink-0">
            <a href="{{ $whatsappUrl }}" target="_blank" class="w-full py-2.5 px-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm active:scale-98 transition-all">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">chat</span>
                <span>{{ __('mobile.drawer.whatsapp_direct') }}</span>
            </a>
            <span class="text-[10px] text-clinic-muted text-center font-bold block">{{ __('mobile.drawer.footer_note', ['doctor' => $doctorName]) }}</span>
        </div>
        @endif
    </aside>
</div>
