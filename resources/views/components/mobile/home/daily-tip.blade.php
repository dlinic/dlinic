@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'tipTitle' => 'أهمية قياس الضغط في أوقات الراحة',
    'tipText' => 'يُفضل دائماً أخذ قراءة ضغط الدم في الصباح بعد الاستيقاظ بربع ساعة، وتدوينها في سجلك الطبي بالتطبيق لمراجعتها معاً في كشفك القادم.',
])

{{--
    ==============================================================================
    🌟 Daily Medical Tip Component
    Highlights personalized health advice from the doctor with sharing action.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">tips_and_updates</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">نصيحة {{ $doctorName }} لليوم</h2>
        </div>
    </div>

    <div class="bg-gradient-to-l from-amber-500/[0.08] via-clinic-card to-clinic-card border border-amber-500/25 rounded-2xl p-4 flex items-start gap-3 shadow-2xs">
        <div class="w-10 h-10 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 shadow-2xs">
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">vital_signs</span>
        </div>
        <div class="space-y-1.5 min-w-0 flex-1">
            <h3 id="tip-title" class="text-xs font-bold text-clinic-text leading-snug">{{ $tipTitle }}</h3>
            <p id="tip-text" class="text-[11px] text-clinic-muted leading-relaxed">
                "{{ $tipText }}"
            </p>
            <div class="flex items-center justify-between pt-1.5 border-t border-amber-500/15">
                <span class="text-[9px] text-clinic-primary font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">verified</span>
                    <span>{{ $doctorName }}</span>
                </span>
                <button type="button" aria-label="مشاركة النصيحة" class="text-clinic-muted hover:text-clinic-primary text-[10px] font-medium flex items-center gap-1 transition-colors active:scale-95">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">share</span>
                    <span>مشاركة</span>
                </button>
            </div>
        </div>
    </div>
</section>
