@props([
    'guidelines' => []
])

{{--
    ==============================================================================
    📋 Immediate First Aid Guidelines Card Component
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 select-none text-right">
    <!-- Header with Amber Warning Pill -->
    <div class="flex items-center gap-2.5 border-b border-clinic-border/60 pb-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/25 shrink-0">
            <span class="material-symbols-outlined text-[18px]">warning</span>
        </div>
        <div>
            <h4 class="text-xs font-black text-clinic-text leading-tight">تعليمات عاجلة لحين وصول الرعاية الطبية</h4>
            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">خطوات إسعافية هامة للحفاظ على استقرار الحالة</p>
        </div>
    </div>

    <!-- Step by Step List -->
    <ul class="p-0 m-0 list-none space-y-2.5 text-right">
        @foreach ($guidelines as $index => $guideline)
            <li class="flex items-start gap-2.5">
                <span
                    class="w-5 h-5 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 text-[10px] font-mono font-black flex items-center justify-center shrink-0 mt-0.5 select-none">
                    {{ $index + 1 }}
                </span>
                <span class="flex-1 text-right text-xs font-bold text-clinic-text leading-relaxed">{{ $guideline }}</span>
            </li>
        @endforeach
    </ul>
</div>
