@props([
    'title' => 'تعذر استخدام الكاميرا؟',
    'placeholder' => 'أدخل كود الطبيب (مثال: DR-88219)',
])

{{--
    ==============================================================================
    🌟 Manual Code Input Fallback Component
    Allows patients to manually type clinic code when camera is not accessible.
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 select-none">
    <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-[18px] text-clinic-primary" aria-hidden="true">keyboard</span>
        <h4 class="text-xs font-black text-clinic-text">{{ $title }}</h4>
    </div>

    <form id="manual-code-form" class="flex items-center gap-2" onsubmit="return false;">
        <div class="relative flex-1">
            <input type="text"
                   id="manual-doctor-code-input"
                   placeholder="{{ $placeholder }}"
                   dir="ltr"
                   class="w-full py-2.5 px-3 rounded-xl bg-clinic-bg border border-clinic-border text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary placeholder:text-clinic-muted/60 text-center tracking-wider uppercase transition-all" />
        </div>

        <button type="submit"
                id="manual-code-submit-btn"
                class="py-2.5 px-4 rounded-xl bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 text-xs font-black transition-all active:scale-95 cursor-pointer shrink-0">
            تحقق
        </button>
    </form>
</div>
