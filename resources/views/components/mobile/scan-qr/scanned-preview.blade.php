@props([
    'doctorId' => 2,
    'doctorCode' => 'DR-QR-88219',
    'doctorName' => null,
    'doctorSpecialty' => null,
    'doctorBranches' => null,
    'doctorImage' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=300&auto=format&fit=crop&q=80',
    'confirmUrl' => '/mobile/home?doctor_id=2',
    'workspacesUrl' => '/mobile/workspaces',
])

@php
    $displayDoctorName = $doctorName ?? __('mobile.scan_qr.sample_doctor_name');
    $displayDoctorSpecialty = $doctorSpecialty ?? __('mobile.scan_qr.sample_doctor_specialty');
    $displayDoctorBranches = $doctorBranches ?? __('mobile.scan_qr.sample_doctor_branches');
@endphp

{{--
    ==============================================================================
    🌟 Scanned Doctor Preview Card Component
    Shows verified doctor details detected by camera with confirmation action.
    ==============================================================================
--}}
<div
    id="scanned-doctor-card"
    class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary bg-clinic-primary-light/10 shadow-sm shadow-clinic-primary/10 space-y-3.5 select-none transition-all">
    <!-- Status Header: Recognition Badge + Code -->
    <div class="flex items-center justify-between">
        <span
            class="text-[10px] font-black px-2.5 py-1 rounded-full bg-clinic-success-light text-clinic-success flex items-center gap-1.5 border border-clinic-success/20">
            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
            <span>{{ __('mobile.scan_qr.doctor_recognized') }}</span>
        </span>
        <span id="scanned-doctor-code" class="text-[9px] text-clinic-muted font-mono font-bold bg-clinic-bg-subtle px-2 py-0.5 rounded-md border border-clinic-border/60">
            {{ $doctorCode }}
        </span>
    </div>

    <!-- Doctor Profile Summary -->
    <div class="flex items-center gap-3">
        <!-- Clean Circular Avatar -->
        <div class="relative shrink-0">
            <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                <img id="scanned-doctor-avatar" src="{{ $doctorImage }}" alt="{{ $displayDoctorName }}" class="w-full h-full object-cover rounded-full"/>
            </div>
            <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card" title="{{ __('mobile.common.available_now') }}"></span>
        </div>

        <div class="text-start min-w-0 flex-1 space-y-0.5">
            <div class="flex items-center gap-1.5">
                <h3 id="scanned-doctor-name" class="text-xs font-black text-clinic-text truncate">{{ $displayDoctorName }}</h3>
                <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
            </div>
            <p id="scanned-doctor-specialty" class="text-[10px] text-clinic-primary font-bold truncate">{{ $displayDoctorSpecialty }}</p>
            <div class="pt-0.5">
                <span id="scanned-doctor-branches"
                    class="inline-flex px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 text-[9px] truncate max-w-full">
                    {{ $displayDoctorBranches }}
                </span>
            </div>
        </div>
    </div>

    <!-- Sync Features Checklist -->
    <div class="p-2.5 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-[10px] text-clinic-muted space-y-1.5 text-start">
        <div class="flex items-center gap-1.5 text-clinic-text font-bold">
            <span class="material-symbols-outlined text-[14px] text-clinic-success shrink-0" aria-hidden="true">check_circle</span>
            <span>{{ __('mobile.scan_qr.feature_sync') }}</span>
        </div>
        <div class="flex items-center gap-1.5 text-clinic-text font-bold">
            <span class="material-symbols-outlined text-[14px] text-clinic-success shrink-0" aria-hidden="true">check_circle</span>
            <span>{{ __('mobile.scan_qr.feature_switch') }}</span>
        </div>
    </div>

    <!-- Actions Group -->
    <div class="pt-1">
        <!-- Confirm Addition CTA -->
        <a href="{{ $confirmUrl }}"
           id="confirm-add-doctor-btn"
           data-doctor-id="{{ $doctorId }}"
           data-clinic-id="{{ $doctorId }}"
           class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-1.5 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
            <span>{{ __('mobile.scan_qr.btn_confirm_add') }}</span>
        </a>
    </div>
</div>
