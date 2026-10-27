@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'specialty' => 'استشاري التخصص والرعاية الطبية',
    'avatar' => '',
    'badge' => 'موثق ومعتمد طبياً',
    'stats' => [],
])

<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-clinic-primary/15 via-clinic-card to-clinic-card border border-clinic-primary/20 p-4 shadow-sm">
    <!-- خلفية أيقونية خافتة -->
    <div class="absolute -left-6 -bottom-6 text-clinic-primary/5 select-none pointer-events-none">
        <span class="material-symbols-outlined text-[120px]">psychology_alt</span>
    </div>

    <div class="relative z-10 flex items-start gap-3.5">
        <!-- صورة الطبيب مع شارة التوثيق والنبض الأخضر -->
        <div class="relative shrink-0">
            <div class="w-14 h-14 rounded-2xl overflow-hidden border-2 border-clinic-primary/40 shadow-sm p-0.5 bg-clinic-card">
                <img src="{{ $avatar ?: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80' }}" 
                     alt="{{ $doctorName }}" 
                     class="w-full h-full object-cover rounded-xl" />
            </div>
            <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center ring-2 ring-clinic-card shadow-xs" title="موثق">
                <span class="material-symbols-outlined text-[13px] font-black">verified</span>
            </span>
        </div>

        <!-- معلومات الطبيب والاعتماد الطبي -->
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1.5 flex-wrap">
                <h3 class="text-xs font-black text-clinic-text leading-tight truncate">{{ $doctorName }}</h3>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[9px] font-black border border-emerald-500/20">
                    {{ $badge }}
                </span>
            </div>
            <p class="text-[10px] text-clinic-muted font-bold mt-0.5 truncate">{{ $specialty }}</p>
            <p class="text-[10px] text-clinic-text/80 font-medium mt-1 leading-snug">
                بنك المعرفة الطبي المباشر: إجابات معتمدة علمياً لمساعدة المرضى والتثقيف الصحي الشامل.
            </p>
        </div>
    </div>

    <!-- إحصائيات سريعة للأسئلة والإجابات -->
    <div class="grid grid-cols-3 gap-2 mt-3.5 pt-3 border-t border-clinic-border/60 text-center">
        <div class="bg-clinic-bg-subtle/70 rounded-2xl p-2 border border-clinic-border/40">
            <span class="block text-xs font-black text-clinic-primary font-mono">{{ $stats['total_answers'] ?? '1,400+' }}</span>
            <span class="text-[9px] text-clinic-muted font-bold">إجابة معتمدة</span>
        </div>
        <div class="bg-clinic-bg-subtle/70 rounded-2xl p-2 border border-clinic-border/40">
            <span class="block text-xs font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ $stats['patients_helped'] ?? '18K+' }}</span>
            <span class="text-[9px] text-clinic-muted font-bold">مريض مستفيد</span>
        </div>
        <div class="bg-clinic-bg-subtle/70 rounded-2xl p-2 border border-clinic-border/40">
            <span class="block text-xs font-black text-amber-600 dark:text-amber-400 font-bold">{{ $stats['avg_response'] ?? 'ساعتين' }}</span>
            <span class="text-[9px] text-clinic-muted font-bold">معدل الرد</span>
        </div>
    </div>
</div>
