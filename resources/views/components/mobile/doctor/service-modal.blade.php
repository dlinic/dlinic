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
         class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[28px] p-4 sm:p-5 shadow-[0_-15px_40px_rgba(0,0,0,0.35)] transform transition-transform duration-300 ease-out translate-y-full max-h-[85%] overflow-y-auto pointer-events-auto space-y-3.5 hide-scrollbar">
        
        <!-- Pull Handle Indicator -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto mb-1 cursor-pointer transition-colors" id="service-modal-handle"></div>

        <!-- Sheet Header -->
        <div class="flex items-start justify-between gap-3 border-b border-clinic-border pb-3">
            <div class="flex items-center gap-3 min-w-0">
                <div id="service-modal-icon-container" class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs">
                    <span id="service-modal-icon" class="material-symbols-outlined text-[24px]">monitor_heart</span>
                </div>
                <div class="min-w-0">
                    <h3 id="service-modal-title" class="text-xs sm:text-sm font-black text-clinic-text leading-tight truncate">اسم الخدمة</h3>
                    <span id="service-modal-subtitle" class="text-[10px] text-clinic-muted font-medium block mt-0.5 truncate">وصف مصغر للخدمة</span>
                </div>
            </div>

            <!-- Close Button -->
            <button id="service-modal-close-btn" 
                    type="button" 
                    aria-label="إغلاق" 
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- Meta Quick Chips (Duration & Price) -->
        <div class="grid grid-cols-2 gap-2">
            <div class="flex items-center gap-2 bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                    <span class="material-symbols-outlined text-[13px]">timer</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">المدة التقديرية</span>
                    <span id="service-modal-duration" class="font-bold text-[11px] text-clinic-text block truncate mt-0.5">15 دقيقة</span>
                </div>
            </div>

            <div class="flex items-center gap-2 bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border">
                <div class="w-6 h-6 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[13px]">payments</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">التكلفة المتوقعة</span>
                    <span id="service-modal-price" class="font-black text-[11px] text-clinic-primary block truncate mt-0.5">350 ج.م</span>
                </div>
            </div>
        </div>

        <!-- Detailed Description Section -->
        <div class="space-y-1">
            <h4 class="text-[11px] font-black text-clinic-text flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary">info</span>
                <span>عن الفحص والإجراء الطبي</span>
            </h4>
            <p id="service-modal-description" class="text-[11px] text-clinic-muted leading-relaxed font-medium bg-clinic-bg-subtle/60 p-2.5 rounded-xl border border-clinic-border/70 text-justify">
                تفاصيل الفحص الطبي تظهر هنا...
            </p>
        </div>

        <!-- Pre-exam Instructions Box -->
        <div class="space-y-1">
            <h4 class="text-[11px] font-black text-clinic-text flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-amber-500">assignment_turned_in</span>
                <span>تعليمات وتحضيرات ما قبل الفحص</span>
            </h4>
            <div class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-2.5 space-y-1">
                <ul id="service-modal-instructions" class="space-y-1 text-[10px] text-clinic-text/90 font-medium">
                    <!-- Dynamic instruction items injected by JS -->
                </ul>
            </div>
        </div>

        <!-- Direct Booking Action Button -->
        <div class="pt-1">
            <a id="service-modal-booking-btn" 
               href="/mobile/booking" 
               class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black py-2.5 rounded-xl flex items-center justify-center gap-1.5 shadow-xs active:scale-95 transition-all text-xs">
                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                <span>حجز موعد لهذه الخدمة الآن</span>
            </a>
        </div>

    </div>
</div>
