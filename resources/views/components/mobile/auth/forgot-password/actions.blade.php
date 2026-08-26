@props([
    'loginUrl' => '/mobile/login',
    'btnText' => 'إرسال رمز التحقق',
])

{{--
    ==============================================================================
    🌟 Forgot Password Actions & Back Link Component
    ==============================================================================
--}}
<div class="space-y-4 pt-1 select-none">
    <!-- Submit Button -->
    <button type="submit"
            id="forgot-submit-btn"
            class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="forgot-submit-text">{{ $btnText }}</span>
        <span class="material-symbols-outlined text-[18px]" id="forgot-submit-icon" aria-hidden="true">send</span>
    </button>

    <!-- Return to Login Link -->
    <div class="text-center pt-0.5">
        <a href="{{ $loginUrl }}"
           class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors inline-flex items-center justify-center gap-1 mx-auto py-1 px-3 rounded-xl hover:bg-clinic-primary-light cursor-pointer">
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
            <span>العودة لتسجيل الدخول</span>
        </a>
    </div>
</div>
