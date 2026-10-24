@props([
    'advice' => []
])

@php
    $doctorName = $advice['doctor_name'] ?? 'د. سارة أحمد حسن';
    $specialty = $advice['doctor_specialty'] ?? 'استشاري أمراض القلب والأوعية الدموية';
    $summary = $advice['advice_summary'] ?? 'معدلات ضغطك مستقرة وممتازة هذا الأسبوع، استمر على نفس الجرعة الدوائية الصباحية والمشي 30 دقيقة يومياً.';
    $rules = $advice['rules'] ?? [
        'الجلوس باسترخاء والهدوء لمدة 5 دقائق قبل بدء أخذ القياس.',
        'وضع كفة الجهاز على الذراع مباشرة وفي نفس مستوى القلب تماماً.',
        'الامتناع عن الكافيين (القهوة والشاي) والتدخين قبل القياس بـ 30 دقيقة.',
        'أخذ القياس مرتين متتاليتين يفصل بينهما دقيقة واعتماد المتوسط.'
    ];
@endphp

<!-- 🌟 مودال أسفل الشاشة (Bottom Sheet) لإرشادات ونصائح قياس ضغط الدم -->
<div id="doctor-advice-modal" 
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300" 
     role="dialog" 
     aria-modal="true" 
     dir="rtl">
    
    <!-- خلفية معتمة -->
    <div id="doctor-advice-backdrop" 
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer" 
         onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"></div>

    <!-- نافذة البوتوم شيت -->
    <div id="doctor-advice-sheet" 
         class="relative w-full max-h-[90%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-right">
        
        <!-- مقبض السحب بالأعلى -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors" 
             onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">health_and_safety</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">إرشادات القياس السليم</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">نصائح وتوجيهات {{ $doctorName }}</p>
                </div>
            </div>
            <button type="button" 
                    onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- بطاقة توصية الطبيب المباشرة -->
        <div class="bg-clinic-primary-soft/40 border border-clinic-primary/20 rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-clinic-primary text-[18px]">verified</span>
                <span class="text-xs font-black text-clinic-primary">توصية الطبيب المتابع:</span>
            </div>
            <p class="text-[11px] text-clinic-text font-medium leading-relaxed">{{ $summary }}</p>
        </div>

        <!-- القواعد الذهبية لقياس دقيق -->
        <div class="space-y-2">
            <h4 class="text-xs font-black text-clinic-text">القواعد الذهبية لقياس دقيق:</h4>
            
            <div class="space-y-2">
                @foreach ($rules as $index => $rule)
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">
                            {{ $index + 1 }}
                        </span>
                        <p class="text-[11px] text-clinic-text font-medium leading-relaxed">{{ $rule }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- زر الإغلاق -->
        <div class="pt-1">
            <button type="button" 
                    onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"
                    class="w-full h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span>فهمت التعليمات</span>
            </button>
        </div>

    </div>
</div>
