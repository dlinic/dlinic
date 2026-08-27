@props([
    'btnText' => 'حفظ وتحديث كلمة المرور',
])

{{--
    ==============================================================================
    🌟 New Password Submit Action Component
    ==============================================================================
--}}
<div class="space-y-3 pt-2 select-none">
    <button type="submit"
            id="new-password-submit-btn"
            class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="new-password-submit-text">{{ $btnText }}</span>
        <span class="material-symbols-outlined text-[18px]" id="new-password-submit-icon" aria-hidden="true">check</span>
    </button>
</div>
