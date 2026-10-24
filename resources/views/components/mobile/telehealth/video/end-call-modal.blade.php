{{-- 
    ==============================================================================
    🛑 End Call Confirmation Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="end-call-modal-wrapper"
     class="hidden absolute inset-0 z-50 flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="rtl">

    <!-- خلفية معتمة -->
    <div id="end-call-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         onclick="window.closeEndCallModal && window.closeEndCallModal()">
    </div>

    <!-- نافذة التأكيد السفلية -->
    <div id="end-call-sheet"
         class="relative w-full bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-6 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-4">
        
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             onclick="window.closeEndCallModal && window.closeEndCallModal()"></div>

        <!-- الأيقونة التنبيهية والعنوان -->
        <div class="flex flex-col items-center text-center space-y-2 pt-1">
            <div class="w-14 h-14 rounded-2xl bg-rose-500/15 border border-rose-500/25 text-rose-500 flex items-center justify-center shadow-xs">
                <span class="material-symbols-outlined text-[30px] rotate-[135deg]">call</span>
            </div>
            <h4 class="text-sm font-black text-clinic-text">إنهاء مكالمة الاستشارة المرئية</h4>
            <p class="text-xs text-clinic-muted max-w-[280px] leading-relaxed">
                هل أنت متأكد من رغبتك في مغادرة جلسة الاتصال المباشر مع {{ $doctorName ?? 'د. سارة أحمد حسن' }}؟
            </p>
        </div>

        <!-- أزرار الإجراءات -->
        <div class="flex flex-col gap-2.5 pt-2">
            <button type="button"
                    id="btn-confirm-end-call"
                    class="w-full py-3.5 px-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black transition-all active:scale-[0.98] shadow-md shadow-rose-600/30 flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">call_end</span>
                <span>تأكيد إنهاء الاستشارة</span>
            </button>

            <button type="button"
                    onclick="window.closeEndCallModal && window.closeEndCallModal()"
                    class="w-full py-3 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-xs font-bold transition-all active:scale-[0.98] flex items-center justify-center cursor-pointer">
                <span>الاستمرار في المكالمة</span>
            </button>
        </div>
    </div>
</div>
