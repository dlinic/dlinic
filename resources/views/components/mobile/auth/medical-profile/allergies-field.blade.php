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
        <label class="allergy-card flex items-center gap-2.5 p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_none_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
            <span class="text-xs font-bold text-clinic-text leading-snug">{{ __('mobile.complete_profile.allergy_none') }}</span>
        </label>

        <!-- 2. حساسية البنسلين -->
        <label class="allergy-card flex items-center gap-2.5 p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_penicillin_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
            <span class="text-xs font-bold text-clinic-text leading-snug">{{ __('mobile.complete_profile.allergy_penicillin') }}</span>
        </label>

        <!-- 3. حساسية الأسبرين والمسكنات -->
        <label class="allergy-card flex items-center gap-2.5 p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_aspirin_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
            <span class="text-xs font-bold text-clinic-text leading-snug">{{ __('mobile.complete_profile.allergy_aspirin') }}</span>
        </label>

        <!-- 4. حساسية أدوية السلفا -->
        <label class="allergy-card flex items-center gap-2.5 p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="allergies_quick[]" value="{{ __('mobile.complete_profile.allergy_sulfa_val') }}" class="allergy-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
            <span class="text-xs font-bold text-clinic-text leading-snug">{{ __('mobile.complete_profile.allergy_sulfa') }}</span>
        </label>
    </div>

    <!-- Optional other allergy custom input field -->
    <div class="pt-0.5">
        <x-mobile.auth.input-field
            type="text"
            id="medical-allergies-input"
            name="{{ $name }}"
            icon="edit_note"
            placeholder="{{ __('mobile.complete_profile.allergy_other_placeholder') }}"
        />
    </div>
</div>
