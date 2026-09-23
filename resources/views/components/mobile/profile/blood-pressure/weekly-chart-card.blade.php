@props([
    'points' => [],
    'average' => '121/80'
])

@php
    $chartPoints = !empty($points) ? $points : [
        ['day' => 'السبت', 'sys' => 125, 'dia' => 82, 'hr' => 76, 'status' => 'طبيعي'],
        ['day' => 'الأحد', 'sys' => 122, 'dia' => 80, 'hr' => 72, 'status' => 'طبيعي'],
        ['day' => 'الإثنين', 'sys' => 118, 'dia' => 78, 'hr' => 70, 'status' => 'مثالي'],
        ['day' => 'الثلاثاء', 'sys' => 130, 'dia' => 85, 'hr' => 82, 'status' => 'مرتفع طفيفاً'],
        ['day' => 'الأربعاء', 'sys' => 124, 'dia' => 81, 'hr' => 75, 'status' => 'طبيعي'],
        ['day' => 'الخميس', 'sys' => 120, 'dia' => 80, 'hr' => 74, 'status' => 'طبيعي'],
        ['day' => 'الجمعة', 'sys' => 119, 'dia' => 79, 'hr' => 71, 'status' => 'مثالي'],
    ];
@endphp

<!-- 🌟 بطاقة الرسم البياني الأسبوعي لمستويات ضغط الدم (تصميم نقي وواضح) -->
<div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4 text-right select-none" dir="rtl">
    
    <!-- رأس الرسم البياني -->
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/60 pb-3">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-clinic-primary"></span>
            <h4 class="text-xs font-black text-clinic-text">معدل الضغط خلال الأسبوع</h4>
        </div>
        <span class="text-[10px] text-clinic-primary font-bold font-mono" dir="ltr">متوسط: {{ $average }} mmHg</span>
    </div>

    <!-- حاوية الرسم البياني بدون أي تداخل نصوص -->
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
                <span>طبيعي (&lt;130)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span>مرتفع طفيفاً (130+)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 border-b-2 border-dashed border-emerald-500"></span>
                <span>المعدل المستهدف 120</span>
            </div>
        </div>

    </div>

</div>
