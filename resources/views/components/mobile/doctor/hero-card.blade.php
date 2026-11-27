@props([
    'name' => null,
    'specialty' => null,
    'avatar' => '/images/default-doctor.svg',
    'experience' => null,
    'degree' => null,
    'branchesCount' => null,
    'doctorCode' => null,
    'clinicName' => null,
    'certificates' => [],
])
@php
    $name = $name ?? __('mobile.doctor_components.hero_default_name');
    $specialty = $specialty ?? __('mobile.doctor_components.hero_default_specialty');
    $experience = $experience ?? __('mobile.doctor_components.hero_default_exp');
    $degree = $degree ?? __('mobile.doctor_components.hero_default_degree');
    $branchesCount = $branchesCount ?? __('mobile.doctor_components.hero_default_branches');
@endphp

<div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden transition-all text-center">
    <div class="flex flex-col items-center text-center space-y-2.5">

        <div class="relative shrink-0 mx-auto">
            <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                <img src="{{ $avatar }}" alt="{{ $name }}" class="w-full h-full object-cover rounded-full"/>
            </div>
            <span class="absolute bottom-0.5 right-0.5 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card" title="{{ __('mobile.doctor_components.present_at_clinic') }}"></span>
        </div>

        <div class="space-y-0.5">
            <div class="flex items-center justify-center gap-1.5">
                <h1 class="text-base font-black text-clinic-text tracking-tight">{{ $name }}</h1>
                <span class="material-symbols-outlined text-[18px] text-clinic-primary fill shrink-0" aria-hidden="true" title="{{ __('mobile.doctor_components.certified_doctor') }}">verified</span>
            </div>
            <p class="text-xs font-bold text-clinic-primary">{{ $specialty }}</p>
        </div>

        <div class="flex flex-col items-center gap-1.5 justify-center">
            <div class="flex items-center gap-1.5 justify-center">
                @if ($doctorCode)
                <span class="px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60 text-[10px]">
                    {{ $doctorCode }}
                </span>
                @endif
                @if ($clinicName)
                <span
                    class="px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 text-[10px] flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px] text-clinic-primary">location_on</span>
                    <span>{{ $clinicName }}</span>
                </span>
                @endif
            </div>
            @if (!empty($certificates))
            <div class="flex items-center gap-1.5 justify-center">
                @foreach ($certificates as $cert)
                <a href="/mobile/booking/doctor-certificates"
                   class="px-2.5 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold border border-clinic-primary/20 text-[10px] flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                    <span>{{ is_array($cert) ? ($cert['title'] ?? $cert['name'] ?? '') : $cert }}</span>
                </a>
                @endforeach
            </div>
            @endif
        </div>

        <div class="grid grid-cols-3 gap-2 w-full pt-3 px-0.5 border-t border-clinic-border/60">
            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary font-mono">{{ $experience }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">{{ __('mobile.doctor_components.med_experience') }}</span>
            </div>

            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary">{{ $degree }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">{{ __('mobile.doctor_components.academic_degree') }}</span>
            </div>

            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary font-mono">{{ $branchesCount }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">{{ __('mobile.doctor_components.clinic_branches') }}</span>
            </div>
        </div>
    </div>
</div>
