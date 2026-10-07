@props([
    'skipUrl' => '/mobile/home',
    'btnText' => null,
])

@php
    $displayBtnText = $btnText ?? __('mobile.complete_profile.btn_submit');
@endphp

{{--
    ==============================================================================
    🌟 Medical Profile Submit & Skip Actions Component
    ==============================================================================
--}}
<div class="space-y-3 pt-2 select-none">
    <!-- Submit Button -->
    <button type="submit"
            id="medical-profile-submit-btn"
            class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="medical-profile-submit-text">{{ $displayBtnText }}</span>
        <span class="material-symbols-outlined text-[18px]" id="medical-profile-submit-icon" aria-hidden="true">check_circle</span>
    </button>

    <!-- Skip Link -->
    <div class="text-center pt-0.5">
        <a href="{{ $skipUrl }}"
           class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors py-1 px-3 rounded-xl hover:bg-clinic-primary-light cursor-pointer">
            {{ __('mobile.complete_profile.skip_action') }}
        </a>
    </div>
</div>
