@php
    $doctors = [];
    $hasActiveSession = auth('patient')->check() || auth('staff')->check() || auth()->check();
    $backUrl = $hasActiveSession ? '/mobile/active-doctor' : '/mobile/auth-welcome';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.choose_doctor.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            :backUrl="$backUrl"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="__('mobile.choose_doctor.header_title')"
            :subtitle="__('mobile.choose_doctor.header_subtitle')"
        />

        <!-- 🔹 2. Scrollable Selection Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-start">

            <!-- Welcome Guidance Banner -->
            <div id="gateway-welcome-banner-wrapper">
                <x-mobile.gateway.welcome-banner
                    :doctorsCount="0"
                    :description="__('mobile.choose_doctor.banner_desc')"
                />
            </div>

            <!-- Loading Skeleton State -->
            <div id="gateway-loading-skeleton" class="space-y-2.5 pt-1">
                <div class="animate-pulse bg-clinic-card rounded-2xl p-4 border border-clinic-border space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-2/3"></div>
                            <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded w-1/2"></div>
                        </div>
                    </div>
                </div>
                <div class="animate-pulse bg-clinic-card rounded-2xl p-4 border border-clinic-border space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-3/5"></div>
                            <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded w-2/5"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unauthenticated Safe State (Zero Public Doctor Leakage) -->
            <div id="gateway-unauth-state" class="hidden bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">lock</span>
                </div>
                <div class="space-y-1">
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.workspaces.unauth_title') }}</h3>
                    <p class="text-[11px] text-clinic-muted">{{ __('mobile.workspaces.unauth_desc') }}</p>
                </div>
                <div class="flex flex-col gap-2 pt-1">
                    <a href="/mobile/login" class="w-full py-2.5 px-4 rounded-xl bg-clinic-primary text-white text-xs font-black hover:bg-clinic-primary-hover transition-all">
                        {{ __('mobile.workspaces.btn_login') }}
                    </a>
                </div>
            </div>

            <!-- Empty State -->
            <div id="gateway-empty-state" class="hidden bg-clinic-card rounded-2xl p-5 border border-dashed border-clinic-border text-center space-y-3">
                <div class="w-12 h-12 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">domain_disabled</span>
                </div>
                <div class="space-y-1">
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.workspaces.empty_title') }}</h3>
                    <p class="text-[11px] text-clinic-muted">{{ __('mobile.workspaces.empty_desc') }}</p>
                </div>
            </div>

            <!-- Error State -->
            <div id="gateway-error-state" class="hidden bg-clinic-card rounded-2xl p-4 border border-red-200 dark:border-red-900/50 text-center space-y-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[20px]">error_outline</span>
                </div>
                <p id="gateway-error-message" class="text-[11px] text-clinic-muted">{{ __('mobile.workspaces.error_load') }}</p>
                <button type="button" id="gateway-retry-btn" class="px-4 py-2 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-xs font-bold text-clinic-text hover:bg-clinic-primary-light hover:text-clinic-primary transition-all">
                    {{ __('mobile.common.retry') }}
                </button>
            </div>

            <!-- Registered Doctors List -->
            <div class="space-y-2.5 pt-1 hidden" id="gateway-doctors-list">
            </div>

            <!-- Quick Add / Scan QR Card -->
            <x-mobile.gateway.scan-card
                scanUrl="/mobile/scan-qr"
                :label="__('mobile.choose_doctor.scan_quick_add')"
            />

        </div>

        <!-- 🔹 3. Sticky Action Bottom Bar -->
        <x-mobile.gateway.bottom-action
            targetUrl="/mobile/home"
            :btnText="__('mobile.choose_doctor.btn_select_doctor')"
            :caption="__('mobile.choose_doctor.switch_caption')"
        />

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/gatewayPage.js'])
    @endpush
</x-mobile.layout>
