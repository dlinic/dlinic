@props([
    'relName' => 'emergency_relation',
    'phoneName' => 'emergency_phone',
    'defaultRel' => '',
    'defaultPhone' => '',
])

{{--
    ==============================================================================
    🌟 Emergency Contact Row Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-start select-none">
    <label class="text-xs font-black text-clinic-text flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">emergency</span>
        <span>{{ __('mobile.complete_profile.emergency_contact_label') }}</span>
    </label>

    <div class="grid grid-cols-2 gap-2">
        <div>
            <div id="emergency-relation-wrapper" class="flex items-center gap-1.5 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
                <input type="text"
                       id="emergency-relation-input"
                       name="{{ $relName }}"
                       placeholder="{{ __('mobile.complete_profile.emergency_relation_placeholder') }}"
                       value="{{ $defaultRel }}"
                       class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start" />
            </div>
            <p id="emergency-relation-error" class="hidden text-[11px] text-rose-500 font-bold mt-1 text-start" role="alert"></p>
        </div>

        <div>
            <div id="emergency-phone-wrapper" class="flex items-center gap-1.5 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-2 focus-within:ring-clinic-primary/20 shadow-2xs transition-all">
                <input type="tel"
                       id="emergency-phone-input"
                       name="{{ $phoneName }}"
                       placeholder="01012345678"
                       value="{{ $defaultPhone }}"
                       class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-none focus:ring-0 p-0 font-mono text-start placeholder:text-start"
                       dir="ltr" />
            </div>
            <p id="emergency-phone-error" class="hidden text-[11px] text-rose-500 font-bold mt-1 text-start" role="alert"></p>
        </div>
    </div>
</div>
