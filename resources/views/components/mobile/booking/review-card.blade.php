@props([
    'defaultName' => '',
    'defaultPhone' => '',
])

{{-- 
    ==============================================================================
    🌟 Step 3: Booking Review & Confirmation Card Component
    Full-width, high-legibility pre-confirmation summary with zero truncation.
    ==============================================================================
--}}
<section class="space-y-4" id="step-3-container">
    <div class="flex items-center justify-between">
        <x-mobile.section-title 
            title="3. مراجعة وتأكيد الحجز" 
            icon="fact_check" 
        />
        <span class="text-[10px] font-black text-clinic-primary bg-clinic-primary-soft/50 px-2.5 py-1 rounded-xl border border-clinic-primary/25">
            الخطوة الأخيرة
        </span>
    </div>

    <!-- Review Summary Ticket Card -->
    <div class="bg-clinic-card border-2 border-clinic-border rounded-3xl p-4 space-y-4 shadow-sm relative overflow-hidden">
        
        <!-- Header Note -->
        <div class="flex items-center gap-2.5 pb-3 border-b border-clinic-border/70">
            <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
            <div class="min-w-0">
                <h4 class="text-xs font-black text-clinic-text leading-tight">ملخص تفاصيل الكشف</h4>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">يرجى التأكد من صحة الموعد والبيانات قبل التأكيد</p>
            </div>
        </div>

        <!-- Full-Width Detail Rows (No Text Truncation) -->
        <div class="space-y-3">
            
            <!-- 1. Branch Detail Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">فرع العيادة</span>
                    <span id="review-branch-name" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">فرع سموحة</span>
                    <span id="review-branch-address" class="text-[11px] text-clinic-muted font-medium block mt-1 leading-relaxed">شارع فوزي معاذ، سموحة، الإسكندرية</span>
                </div>
            </div>

            <!-- 2. Service Detail Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">medical_services</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">نوع الكشف والخدمة</span>
                    <span id="review-service-title" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">كشف عيادة واستشارة أولى</span>
                    <span class="text-[11px] text-clinic-muted font-medium block mt-1 leading-relaxed">تشخيص سريري شامل وتخطيط العلاج</span>
                </div>
            </div>

            <!-- 3. Date & Time Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">الموعد والتوقيت المحدد</span>
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span id="review-date" class="text-xs font-black text-clinic-text bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border">اليوم (20-08-2026)</span>
                        <span id="review-time" class="text-xs font-black text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg border border-clinic-primary/30" dir="ltr">10:00 ص</span>
                    </div>
                </div>
            </div>

            <!-- 4. Patient Information Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">badge</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">بيانات المريض للتواصل</span>
                    <span id="review-patient-name" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">{{ !empty($defaultName) ? $defaultName : 'المريض' }}</span>
                    <span id="review-patient-phone" class="text-[11px] font-black text-clinic-muted font-mono block mt-1" dir="ltr">{{ !empty($defaultPhone) ? $defaultPhone : '--' }}</span>
                </div>
            </div>

        </div>

        <!-- Perforated Line Effect -->
        <div class="relative py-1">
            <div class="border-t-2 border-dashed border-clinic-border"></div>
            <div class="absolute -right-6 -top-2.5 w-5 h-5 rounded-full bg-clinic-bg border border-clinic-border"></div>
            <div class="absolute -left-6 -top-2.5 w-5 h-5 rounded-full bg-clinic-bg border border-clinic-border"></div>
        </div>

        <!-- Payment & Fees Summary -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/80">
            <div>
                <span class="text-[10px] text-clinic-muted font-bold block">طريقة السداد</span>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-black block mt-0.5">الدفع في العيادة عند الحضور</span>
            </div>
            <div class="text-right">
                <span class="text-[10px] text-clinic-muted font-bold block">إجمالي الرسوم</span>
                <div class="flex items-baseline gap-1 mt-0.5">
                    <span id="review-price-value" class="text-lg font-black text-clinic-primary leading-none">450</span>
                    <span class="text-[11px] font-black text-clinic-primary">ج.م</span>
                </div>
            </div>
        </div>

        <!-- Edit / Back to Step 2 Button -->
        <button type="button" 
                id="edit-booking-details-btn"
                class="w-full py-2.5 bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary font-bold text-xs rounded-2xl flex items-center justify-center gap-1.5 border border-clinic-border transition-colors cursor-pointer active:scale-98">
            <span class="material-symbols-outlined text-[16px]">edit</span>
            <span>تعديل الموعد أو البيانات</span>
        </button>

    </div>
</section>
