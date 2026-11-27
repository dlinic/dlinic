@props([
    'bio' => null,
])
@php
    $bio = $bio ?? __('mobile.doctor_components.bio_default');
@endphp

<section class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3 relative overflow-hidden text-start">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div
                class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">medical_information</span>
            </div>
            <div>
                <h2 class="text-xs font-black text-clinic-text tracking-tight">{{ __('mobile.doctor_components.bio_heading') }}</h2>
            </div>
        </div>
        <span class="text-[9px] font-bold text-clinic-muted px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/60 select-none">{{ __('mobile.doctor_components.bio_badge') }}</span>
    </div>

    <p class="text-[11px] text-clinic-muted leading-relaxed text-justify font-medium">
        {{ $bio }}
    </p>

    <div class="pt-3 border-t border-clinic-border/60 space-y-2">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.doctor_components.excellence_heading') }}</h3>
            </div>
            <span class="text-[9px] font-bold text-clinic-muted">{{ __('mobile.doctor_components.excellence_badge') }}</span>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">ecg</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">{{ __('mobile.doctor_components.specialty_catheter') }}</span>
            </div>

            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">cardiology</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">{{ __('mobile.doctor_components.specialty_heart_failure') }}</span>
            </div>

            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">monitor_heart</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">{{ __('mobile.doctor_components.specialty_arrhythmia') }}</span>
            </div>

            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">vital_signs</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">{{ __('mobile.doctor_components.specialty_echo') }}</span>
            </div>
        </div>
    </div>
</section>
