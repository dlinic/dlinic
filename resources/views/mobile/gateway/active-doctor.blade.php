<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.active_doctor.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="__('mobile.active_doctor.header_title')"
            :subtitle="__('mobile.active_doctor.header_subtitle')"
        />

        <!-- 🔹 2. Scrollable Active Doctor Showcase Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-6 text-start">

            <!-- Loading Skeleton State -->
            <div id="active-doctor-skeleton" class="space-y-4">
                <div class="animate-pulse bg-clinic-card rounded-2xl p-4 border border-clinic-border space-y-2">
                    <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-1/3"></div>
                    <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded w-2/3"></div>
                </div>
                <div class="animate-pulse bg-clinic-card rounded-3xl p-5 border border-clinic-border space-y-4">
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-2xl bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-3/4"></div>
                            <div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-1/2"></div>
                            <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded w-2/3"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unauthenticated Safe State (Immediate Redirect Fallback) -->
            <div id="active-doctor-unauth" class="hidden bg-clinic-card rounded-2xl p-5 border border-clinic-border text-center space-y-3 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">lock</span>
                </div>
                <div class="space-y-1">
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.active_doctor.unauth_title') }}</h3>
                    <p class="text-[11px] text-clinic-muted">{{ __('mobile.active_doctor.unauth_desc') }}</p>
                </div>
                <div class="flex flex-col gap-2 pt-2">
                    <a href="/mobile/login" class="w-full py-2.5 px-4 rounded-xl bg-clinic-primary text-white text-xs font-black hover:bg-clinic-primary-hover transition-all">
                        {{ __('mobile.workspaces.btn_login') }}
                    </a>
                    <a href="/mobile/choose-doctor" class="w-full py-2.5 px-4 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-xs font-bold text-clinic-text hover:bg-clinic-primary-light transition-all">
                        {{ __('mobile.active_doctor.choose_another_clinic') }}
                    </a>
                </div>
            </div>

            <!-- Error State -->
            <div id="active-doctor-error" class="hidden bg-clinic-card rounded-2xl p-4 border border-red-200 dark:border-red-900/50 text-center space-y-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[20px]">error_outline</span>
                </div>
                <p id="active-doctor-error-message" class="text-[11px] text-clinic-muted">{{ __('mobile.active_doctor.error_load') }}</p>
                <div class="flex gap-2 justify-center pt-1">
                    <button type="button" id="active-retry-btn" class="px-4 py-2 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-xs font-bold text-clinic-text hover:bg-clinic-primary-light hover:text-clinic-primary transition-all">
                        {{ __('mobile.common.retry') }}
                    </button>
                    <a href="/mobile/choose-doctor" class="px-4 py-2 rounded-xl bg-clinic-primary text-white text-xs font-bold hover:bg-clinic-primary-hover transition-all">
                        {{ __('mobile.active_doctor.choose_clinic') }}
                    </a>
                </div>
            </div>

            <!-- Active Doctor Dynamic Container -->
            <div id="active-doctor-content" class="hidden space-y-4">

                <!-- Welcome Greeting Banner -->
                <div class="bg-gradient-to-l from-clinic-primary-light/60 via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/25 space-y-1 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span id="active-patient-greeting">{{ __('mobile.active_doctor.welcome') }}</span>
                            <span class="text-base">👋</span>
                        </span>
                        <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-0.5 rounded-full bg-clinic-success/15 text-clinic-success border border-clinic-success/25">
                            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                            <span>{{ __('mobile.active_doctor.connected_now') }}</span>
                        </span>
                    </div>
                    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                        {{ __('mobile.active_doctor.banner_desc') }}
                    </p>
                </div>

                <!-- Active Doctor Hero Card -->
                <div class="relative bg-clinic-card rounded-3xl border-2 border-clinic-primary/30 p-5 shadow-sm shadow-clinic-primary/10 overflow-hidden space-y-4">

                    <!-- Background Accent Glow -->
                    <div class="absolute -top-12 -left-12 w-32 h-32 rounded-full bg-clinic-primary/10 blur-2xl pointer-events-none"></div>

                    <!-- Card Top Badges -->
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                        <!-- Active Status Badge -->
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-light text-clinic-primary text-[10px] font-black border border-clinic-primary/20 shadow-2xs">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-clinic-primary opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-clinic-primary"></span>
                            </span>
                            <span>{{ __('mobile.active_doctor.active_current_doctor') }}</span>
                        </div>

                        <!-- Medical File ID Badge -->
                        <div class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted text-[10px] font-mono font-black border border-clinic-border/60">
                            <span class="material-symbols-outlined text-[13px] text-clinic-primary" aria-hidden="true">badge</span>
                            <span id="active-doctor-file-number">{{ __('mobile.active_doctor.file_prefix') }}: —</span>
                        </div>
                    </div>

                    <!-- Doctor Profile Details -->
                    <div class="flex items-center gap-4">
                        <!-- Doctor Avatar with Ring & Verified Badge -->
                        <div class="relative shrink-0">
                            <div id="active-doctor-avatar-wrapper" class="w-20 h-20 rounded-2xl overflow-hidden p-0.5 bg-gradient-to-tr from-clinic-primary to-clinic-accent shadow-md shadow-clinic-primary/20 flex items-center justify-center">
                                <img id="active-doctor-image"
                                     src=""
                                     alt="{{ __('mobile.active_doctor.doctor_avatar_alt') }}"
                                     class="hidden w-full h-full object-cover rounded-[14px] bg-clinic-bg" />
                                <div id="active-doctor-icon-placeholder" class="w-full h-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center font-bold rounded-[14px]">
                                    <span class="material-symbols-outlined text-[32px]" aria-hidden="true">stethoscope</span>
                                </div>
                            </div>
                            <div class="absolute -bottom-1 -left-1 w-6 h-6 rounded-full bg-white dark:bg-slate-900 shadow-xs flex items-center justify-center" title="{{ __('mobile.active_doctor.verified_doctor') }}">
                                <span class="material-symbols-outlined text-[18px] text-clinic-primary fill" aria-hidden="true">verified</span>
                            </div>
                        </div>

                        <!-- Texts -->
                        <div class="flex-1 min-w-0 space-y-1">
                            <h2 id="active-doctor-name" class="text-sm font-black text-clinic-text truncate">
                                —
                            </h2>
                            <p id="active-doctor-specialty" class="text-xs font-bold text-clinic-primary leading-tight line-clamp-2">
                                —
                            </p>
                            <div class="flex items-center gap-1 text-[11px] text-clinic-muted pt-0.5">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0" aria-hidden="true">location_on</span>
                                <span id="active-doctor-branch" class="truncate">—</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Clinic Status Stats -->
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 text-start space-y-0.5">
                            <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-success">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">event_available</span>
                                <span>{{ __('mobile.active_doctor.clinic_today') }}</span>
                            </div>
                            <p class="text-[11px] font-bold text-clinic-text truncate">
                                {{ __('mobile.active_doctor.available_for_consult') }}
                            </p>
                        </div>

                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 text-start space-y-0.5">
                            <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-primary">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">history</span>
                                <span>{{ __('mobile.active_doctor.last_followup') }}</span>
                            </div>
                            <p class="text-[11px] font-bold text-clinic-text truncate">
                                {{ __('mobile.active_doctor.prev_checkup') }}
                            </p>
                        </div>
                    </div>

                </div>

                <!-- Guidance Note -->
                <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-clinic-bg-subtle/70 border border-clinic-border text-clinic-muted text-[11px] font-medium leading-relaxed">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5" aria-hidden="true">info</span>
                    <span>
                        {!! __('mobile.active_doctor.guidance_note') !!}
                    </span>
                </div>

            </div>

        </div>

        <!-- 🔹 3. Sticky Bottom Action Buttons (Enter & Change) -->
        <div class="p-4 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/80 shadow-lg space-y-2.5 z-30">

            <!-- Primary Action: Enter Clinic -->
            <a href="/mobile/home"
               id="active-enter-clinic-btn"
               class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-2 transition-all">
                <span>{{ __('mobile.active_doctor.btn_enter_clinic') }}</span>
                <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180 transition-transform" aria-hidden="true">arrow_back</span>
            </a>

            <!-- Secondary Action: Change Doctor / Clinic -->
            <a href="/mobile/choose-doctor"
               class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-text border border-clinic-border text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs">
                <span class="material-symbols-outlined text-[18px] text-clinic-muted" aria-hidden="true">swap_horiz</span>
                <span>{{ __('mobile.active_doctor.btn_change_doctor') }}</span>
            </a>

        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/activeDoctorPage.js'])
    @endpush
</x-mobile.layout>