{{--
    ==============================================================================
    🚀 App Update & Force Upgrade Modal (RTL, Pure Tailwind CSS)
    Seamlessly presents required or recommended mobile app updates from AppVersion API.
    ==============================================================================
--}}
<div id="app-update-modal"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md opacity-0 pointer-events-none transition-all duration-300"
     dir="rtl">

    <div id="app-update-modal-card"
         class="w-full max-w-sm bg-clinic-card border border-clinic-border rounded-3xl p-6 shadow-2xl text-center space-y-4 transform scale-95 transition-all duration-300 relative overflow-hidden">

        <!-- Ambient Glow -->
        <div class="absolute -top-12 start-1/2 -translate-x-1/2 w-40 h-40 bg-clinic-primary/15 rounded-full blur-2xl pointer-events-none"></div>

        <!-- Update Icon -->
        <div class="relative inline-flex items-center justify-center">
            <div id="app-update-icon-wrapper" class="w-20 h-20 rounded-3xl bg-clinic-primary/10 border border-clinic-primary/20 flex items-center justify-center shadow-lg shadow-clinic-primary/10 mx-auto">
                <span id="app-update-icon" class="material-symbols-outlined text-[42px] text-clinic-primary animate-pulse">system_update</span>
            </div>
            <span id="app-update-force-badge" class="hidden absolute -bottom-1 -right-1 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-black shadow-xs">
                إجباري
            </span>
        </div>

        <!-- Titles & Content -->
        <div class="space-y-1.5 relative z-10">
            <h3 id="app-update-modal-title" class="text-base font-black text-clinic-text">
                تحديث جديد متوفر
            </h3>
            <p id="app-update-modal-msg" class="text-xs font-semibold text-clinic-muted leading-relaxed max-w-[280px] mx-auto">
                يرجى ترقية التطبيق للاستفادة من أحدث التحسينات الطبية والأمنية المتاحة.
            </p>
        </div>

        <!-- Versions Details -->
        <div class="flex items-center justify-center gap-2 py-2 px-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 text-[11px] font-bold text-clinic-muted">
            <span>الإصدار الحالي: <span id="app-update-client-version" class="font-mono text-clinic-text">1.0.0</span></span>
            <span>←</span>
            <span>الجديد: <span id="app-update-latest-version" class="font-mono text-clinic-primary font-black">1.1.0</span></span>
        </div>

        <!-- Actions -->
        <div class="space-y-2.5 pt-2">
            <a id="app-update-modal-store-btn"
               href="#"
               target="_blank"
               rel="noopener noreferrer"
               class="w-full py-3 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span id="app-update-btn-label">تحديث التطبيق الآن</span>
            </a>

            <button id="app-update-modal-dismiss-btn"
                    type="button"
                    class="w-full py-2.5 px-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-transparent text-clinic-muted hover:text-clinic-text text-xs font-bold transition-all cursor-pointer">
                لاحقاً (تذكيري لاحقاً)
            </button>
        </div>

        <p id="app-update-force-notice" class="hidden text-[10px] text-rose-500 font-bold">
            ⚠️ هذا التحديث إلزامي لمتابعة استخدام خدمات التطبيق لضمان أمان البيانات.
        </p>
    </div>
</div>
