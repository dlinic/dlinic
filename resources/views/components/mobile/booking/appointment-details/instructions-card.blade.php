@props([
    'instructions' => [
        'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس العلامات الحيوية.',
        'إحضار كافة الفحوصات والتحاليل والأشعة السابقة أو قائمة الأدوية الحالية.',
        'في حال إجراء موجات صوتية أو رسم قلب، يفضل ارتداء ملابس مريحة.',
        'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.',
    ],
])

{{--
    ==============================================================================
    🌟 Appointment Details Preparation Guidelines Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 select-none text-right">
    <div class="flex items-center gap-2.5 border-b border-clinic-border/50 pb-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/25 shrink-0">
            <span class="material-symbols-outlined text-[18px]">medical_services</span>
        </div>
        <div class="min-w-0">
            <h4 class="text-xs font-black text-clinic-text">إرشادات التحضير للكشف</h4>
            <span class="text-[10px] text-clinic-muted font-bold block truncate mt-0.5">نصائح هامة لضمان دقة الفحص وسرعة الدخول</span>
        </div>
    </div>

    <ul class="space-y-2 text-xs">
        @foreach ($instructions as $instruction)
            <li class="flex items-start gap-2 text-clinic-muted leading-relaxed">
                <span class="material-symbols-outlined text-[15px] text-emerald-500 shrink-0 mt-0.5">check_circle</span>
                <span class="font-medium text-[11px] text-clinic-text/90">{{ $instruction }}</span>
            </li>
        @endforeach
    </ul>
</div>
