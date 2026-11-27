@props([
    'points' => [],
    'average' => '—'
])

@php
    $chartPoints = $points;
@endphp

<!-- 🌟 بطاقة الرسم البياني الأسبوعي لمستويات ضغط الدم (تصميم نقي وواضح) -->
<div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4 text-start select-none" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- رأس الرسم البياني -->
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/60 pb-3">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-clinic-primary"></span>
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_weekly_title') }}</h4>
        </div>
        <span class="text-[10px] text-clinic-primary font-bold font-mono" dir="ltr">{{ __('mobile.profile.components.bp_weekly_avg', ['avg' => $average]) }}</span>
    </div>

    @if (empty($chartPoints))
        <p class="text-xs text-clinic-muted text-center py-6">{{ __('mobile.profile.components.bp_weekly_empty') }}</p>
    @else
    <!-- حاوية الرسم البياني -->
    <div class="space-y-3">
        
        <!-- منطقة الرسم والأعمدة البيانية -->
        <div class="relative h-44 w-full bg-clinic-bg-subtle/60 rounded-2xl p-4 border border-clinic-border/50 flex flex-col justify-between">
            
            <!-- خلفية الخطوط المرجعية الأفقية النظيفة (بدون نصوص تغطي الأعمدة) -->
            <div class="absolute inset-x-4 top-8 border-b border-dashed border-rose-500/20 pointer-events-none"></div>
            <div class="absolute inset-x-4 top-20 border-b border-dashed border-emerald-500/20 pointer-events-none"></div>
            <div class="absolute inset-x-4 bottom-12 border-b border-dashed border-blue-500/20 pointer-events-none"></div>

            <!-- شبكة الأعمدة للأيام السبعة -->
            <div class="relative z-10 grid grid-cols-7 gap-1.5 h-full items-end pb-1">
                @foreach ($chartPoints as $pt)
                    @php
                        // حساب الارتفاع بدقة بناء على الضغط الانقباضي (100 إلى 145)
                        $percent = max(30, min(95, round((($pt['sys'] - 90) / 55) * 100)));
                        $isElevated = ($pt['sys'] >= 130);
                        $barClass = $isElevated 
                            ? 'bg-amber-500 hover:bg-amber-600' 
                            : 'bg-clinic-primary hover:bg-clinic-primary-hover';
                    @endphp
                    
                    <div class="flex flex-col items-center justify-end h-full group relative cursor-pointer"
                         title="{{ $pt['day'] }}: {{ $pt['sys'] }}/{{ $pt['dia'] }} mmHg">
                        
                        <!-- القيمة الرقمية واضحة أعلى العمود -->
                        <span class="text-[10px] font-mono font-black mb-1.5 {{ $isElevated ? 'text-amber-600 dark:text-amber-400' : 'text-clinic-text' }}">
                            {{ $pt['sys'] }}
                        </span>

                        <!-- العمود البياني المكتمل -->
                        <div class="w-full max-w-[20px] rounded-t-xl transition-all duration-300 shadow-2xs {{ $barClass }}"
                             style="height: {{ $percent }}%;"></div>

                        <!-- اسم اليوم أسفل العمود -->
                        <span class="text-[9px] font-bold text-clinic-muted mt-2 group-hover:text-clinic-text transition-colors">
                            {{ $pt['day'] }}
                        </span>
                    </div>
                @endforeach
            </div>

        </div>

        <!-- دليل الخطوط والألوان في الأسفل لتجنب أي تداخل -->
        <div class="flex items-center justify-between text-[9px] text-clinic-muted font-bold px-1 pt-0.5">
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-clinic-primary"></span>
                <span>{{ __('mobile.profile.components.bp_legend_normal') }}</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span>{{ __('mobile.profile.components.bp_legend_elevated') }}</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 border-b-2 border-dashed border-emerald-500"></span>
                <span>{{ __('mobile.profile.components.bp_legend_target') }}</span>
            </div>
        </div>

    </div>
    @endif

</div>
