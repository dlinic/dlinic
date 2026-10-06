@props([
    'name' => 'allergies',
    'value' => '',
    'label' => null,
    'placeholder' => null,
])

@php
    $displayLabel = $label ?? __('mobile.complete_profile.allergies_label');
@endphp

{{--
    ==============================================================================
    🌟 Drug Allergies Input Field Component
    ==============================================================================
--}}
{{--
    ==============================================================================
    🌟 Drug Allergies Card Selector Grid & Custom Input Component
    ==============================================================================
--}}
<div class="space-y-2 text-start select-none">
    <label class="text-xs font-black text-clinic-text flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-amber-500" aria-hidden="true">warning</span>
        <span>{{ $displayLabel }}</span>
    </label>

    <div class="grid grid-cols-2 gap-2">
        <!-- 1. لا يوجد حساسية -->
        <label class="allergy-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.allergy_none') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_none_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 2. حساسية البنسلين -->
        <label class="allergy-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.allergy_penicillin') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_penicillin_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 3. حساسية الأسبرين والمسكنات -->
        <label class="allergy-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.allergy_aspirin') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_aspirin_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 4. حساسية أدوية السلفا -->
        <label class="allergy-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.allergy_sulfa') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_sulfa_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>
    </div>

    <!-- Optional other allergy custom input field -->
    <div class="pt-0.5">
        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
            <span class="material-symbols-outlined text-[16px] text-clinic-muted shrink-0" aria-hidden="true">edit_note</span>
            <input type="text"
                   id="medical-allergies-input"
                   name="{{ $name }}"
                   placeholder="{{ __('mobile.complete_profile.allergy_other_placeholder') }}"
                   class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start placeholder:text-clinic-muted" />
        </div>
        <p id="medical-allergies-error" class="hidden text-[11px] text-rose-500 font-bold mt-1 text-start" role="alert"></p>
    </div>
</div>
