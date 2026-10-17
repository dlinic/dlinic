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
        <x-mobile.auth.input-field
            type="text"
            id="emergency-relation-input"
            name="{{ $relName }}"
            placeholder="{{ __('mobile.complete_profile.emergency_relation_placeholder') }}"
            value="{{ $defaultRel }}"
        />

        <x-mobile.auth.phone-field
            id="emergency-phone-input"
            name="{{ $phoneName }}"
            placeholder="01xxxxxxxxx"
            value="{{ $defaultPhone }}"
            :hideLabel="true"
        />
    </div>
</div>
