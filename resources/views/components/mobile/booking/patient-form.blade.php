@props([
    'defaultName' => 'محمد عبد الله',
    'defaultPhone' => '01012345678',
])

{{-- 
    ==============================================================================
    🌟 Patient Information Form Component (Mobile Booking)
    Signature inputs with Egyptian phone prefix, micro-focus states & privacy pill.
    ==============================================================================
--}}
<section class="space-y-3" id="step-patient-container">
    <x-mobile.section-title 
        title="5. بيانات المريض وتأكيد التواصل" 
        icon="person" 
    />

    <div class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-sm space-y-4 relative overflow-hidden">
        <!-- Subtle Top Accent Line -->
        <div class="absolute top-0 right-0 left-0 h-1 clinic-patient-gradient"></div>

        <!-- Patient Full Name -->
        <div class="space-y-1.5 pt-1">
            <label for="booking-patient-name" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">badge</span>
                <span>اسم المريض بالكامل <span class="text-rose-500">*</span></span>
            </label>
            <input type="text" 
                   id="booking-patient-name" 
                   name="patient_name" 
                   value="{{ $defaultName }}"
                   placeholder="مثال: أحمد محمد علي" 
                   required
                   class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl px-4 py-3 text-xs font-bold text-clinic-text placeholder:text-clinic-subtle outline-none transition-all">
        </div>

        <!-- Patient Phone Number (Egyptian Mobile) -->
        <div class="space-y-1.5">
            <label for="booking-patient-phone" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">phone_iphone</span>
                <span>رقم الهاتف للتأكيد والتواصل <span class="text-rose-500">*</span></span>
            </label>
            <div class="relative flex items-center">
                <div class="absolute right-3.5 flex items-center gap-1.5 text-clinic-text text-xs font-black pointer-events-none border-l border-clinic-border pl-2.5">
                    <span class="text-base">🇪🇬</span>
                    <span dir="ltr" class="text-clinic-muted font-bold">+20</span>
                </div>
                <input type="tel" 
                       id="booking-patient-phone" 
                       name="patient_phone" 
                       value="{{ $defaultPhone }}"
                       placeholder="01012345678" 
                       dir="ltr"
                       required
                       class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl pr-24 pl-4 py-3 text-xs font-black text-clinic-text placeholder:text-clinic-subtle outline-none transition-all text-left">
            </div>
            <span class="text-[10px] text-clinic-muted block font-medium">سيتم إرسال كود وتفاصيل الموعد وتأكيده عبر الواتساب فوراً.</span>
        </div>

        <!-- Optional Visit Reason / Medical Notes -->
        <div class="space-y-1.5">
            <label for="booking-notes" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">clinical_notes</span>
                <span>سبب الزيارة أو ملاحظات طبية (اختياري)</span>
            </label>
            <textarea id="booking-notes" 
                      name="notes" 
                      rows="2" 
                      placeholder="اكتب هنا أي أعراض أو استفسار تود إبلاغ الطبيب به مسبقاً..." 
                      class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl p-3 text-xs font-medium text-clinic-text placeholder:text-clinic-subtle outline-none resize-none transition-all leading-relaxed"></textarea>
        </div>

        <!-- Privacy & Security Guarantee Banner -->
        <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2 text-[10px] text-clinic-muted">
            <span class="material-symbols-outlined text-[14px] text-emerald-500">lock</span>
            <span>بياناتك الطبية مشفرة ومحمية وفق أعلى معايير الخصوصية.</span>
        </div>
    </div>
</section>
