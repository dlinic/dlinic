{{-- 
    ==============================================================================
    🌟 Doctor Specialized Service Bottom Sheet Modal Component
    Clean, accessible, touch-friendly bottom sheet constrained strictly inside the mobile viewport.
    ==============================================================================
--}}
<div id="service-modal" 
     class="absolute inset-0 z-50 flex items-end justify-center pointer-events-none opacity-0 overflow-hidden transition-opacity duration-300"
     role="dialog"
     aria-modal="true"
     aria-labelledby="service-modal-title"
     aria-hidden="true">
    
    <!-- 1. Backdrop Blur Overlay -->
    <div id="service-modal-backdrop" 
         class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"></div>

    <!-- 2. Animated Bottom Sheet Container (Constrained inside phone shell) -->
    <div id="service-modal-sheet" 
         class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-15px_40px_rgba(0,0,0,0.35)] transform transition-transform duration-300 ease-out translate-y-full max-h-[90%] overflow-y-auto pointer-events-auto space-y-4 hide-scrollbar">
        
        <!-- Pull Handle Indicator -->
        <div class="w-14 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto mb-2 cursor-pointer transition-colors" id="service-modal-handle"></div>

        <!-- Sheet Header -->
        <div class="flex items-start justify-between gap-3 border-b border-clinic-border pb-3.5">
            <div class="flex items-center gap-3 min-w-0">
                <div id="service-modal-icon-container" class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs">
                    <span id="service-modal-icon" class="material-symbols-outlined text-[24px]">monitor_heart</span>
                </div>
                <div class="min-w-0 text-right">
                    <h3 id="service-modal-title" class="text-sm font-black text-clinic-text leading-snug">اسم الخدمة</h3>
                    <span id="service-modal-subtitle" class="text-xs text-clinic-muted font-medium block mt-0.5">وصف مصغر للخدمة</span>
                </div>
            </div>

            <!-- Controls (Expand & Close) -->
            <div class="flex items-center gap-1.5 shrink-0">
                <button id="service-modal-expand-btn" 
                        type="button" 
                        title="تكبير / توسيع النافذة" 
                        aria-label="تكبير / توسيع النافذة" 
                        class="w-8 h-8 rounded-full bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border shadow-2xs transition-all active:scale-95 cursor-pointer">
                    <span id="service-modal-expand-icon" class="material-symbols-outlined text-[16px]">open_in_full</span>
                </button>

                <button id="service-modal-close-btn" 
                        type="button" 
                        aria-label="إغلاق" 
                        class="w-8 h-8 rounded-full bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border shadow-2xs transition-all active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
        </div>

        <!-- Meta Quick Chips (Duration & Price - Icons on Right for RTL) -->
        <div class="grid grid-cols-2 gap-2.5">
            <div class="flex items-center gap-3 bg-white dark:bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                    <span class="material-symbols-outlined text-[18px]">timer</span>
                </div>
                <div class="min-w-0 text-right">
                    <span class="text-[10px] text-clinic-muted block leading-tight font-medium">المدة التقديرية</span>
                    <span id="service-modal-duration" class="font-black text-xs text-clinic-text block mt-0.5">15 دقيقة</span>
                </div>
            </div>

            <div class="flex items-center gap-3 bg-white dark:bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                </div>
                <div class="min-w-0 text-right">
                    <span class="text-[10px] text-clinic-muted block leading-tight font-medium">التكلفة المتوقعة</span>
                    <span id="service-modal-price" class="font-black text-xs text-clinic-primary block font-mono mt-0.5">350 ج.م</span>
                </div>
            </div>
        </div>

        <!-- Detailed Description Section -->
        <div class="space-y-1.5 text-right">
            <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">info</span>
                <span>عن الفحص والإجراء الطبي</span>
            </h4>
            <p id="service-modal-description" class="text-xs text-clinic-text/80 leading-relaxed font-medium bg-white dark:bg-clinic-card p-3.5 rounded-2xl border border-clinic-border shadow-2xs text-right">
                تفاصيل الفحص الطبي تظهر هنا...
            </p>
        </div>

        <!-- Pre-exam Instructions Box -->
        <div class="space-y-1.5 text-right">
            <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-amber-500">assignment_turned_in</span>
                <span>تعليمات وتحضيرات ما قبل الفحص</span>
            </h4>
            <div class="bg-amber-500/5 dark:bg-amber-950/20 border border-amber-500/20 rounded-2xl p-3.5 space-y-2">
                <ul id="service-modal-instructions" class="space-y-2 text-xs text-clinic-text/90 font-medium">
                    <!-- Dynamic instruction items injected by JS -->
                </ul>
            </div>
        </div>

        <!-- Direct Booking Action Button (Sticky Footer Style) -->
        <div class="pt-1">
            <a id="service-modal-booking-btn" 
               href="/mobile/booking" 
               class="w-full bg-gradient-to-r from-clinic-primary to-blue-600 hover:from-clinic-primary-hover hover:to-blue-700 text-white font-black py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 active:scale-[0.98] transition-all text-xs cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">calendar_add_on</span>
                <span>حجز موعد لهذه الخدمة الآن</span>
            </a>
            <p class="text-[9px] text-clinic-muted text-center font-medium mt-1">تأكيد فوري للحجز المباشر بالعيادة</p>
        </div>

    </div>
</div>
