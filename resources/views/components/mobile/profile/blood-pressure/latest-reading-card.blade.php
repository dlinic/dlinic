@props([
    'latest' => []
])

@php
    $hasReading = isset($latest['systolic'], $latest['diastolic']);
    $sys = $latest['systolic'] ?? null;
    $dia = $latest['diastolic'] ?? null;
    $pulse = $latest['heart_rate'] ?? null;
    $status = $latest['status'] ?? 'لا توجد قراءة مسجلة';
    $time = $latest['time'] ?? '—';
    $context = $latest['context'] ?? 'لا يوجد سياق مسجل';
@endphp

<!-- 🌟 بطاقة آخر قياس مسجل لضغط الدم والنبض -->
<div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4 text-right select-none" dir="rtl">
    
    <!-- الرأس: آخر قراءة والحالة -->
    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
        <div class="flex items-center gap-1.5 text-[11px] font-bold text-clinic-muted">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
            <span>آخر قياس: <strong class="text-clinic-text">{{ $time }}</strong></span>
        </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-black">
            <span>{{ $status }}</span>
        </span>
    </div>

    <!-- شبكة القراءتين الرئيسية: الضغط والنبض -->
    <div class="grid grid-cols-2 gap-3 text-center">
        <!-- قراءة الضغط -->
        <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/60 space-y-1">
            <span class="text-[10px] text-clinic-muted font-bold block">ضغط الدم (انقباضي / انبساطي)</span>
            <div class="py-0.5">
                <span data-testid="blood-pressure-value" class="text-3xl font-black text-clinic-primary font-mono tracking-tight" dir="ltr">{{ $hasReading ? $sys.'/'.$dia : '—' }}</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-mono block">mmHg</span>
        </div>

        <!-- قراءة النبض -->
        <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/60 space-y-1">
            <span class="text-[10px] text-clinic-muted font-bold block">معدل نبضات القلب</span>
            <div class="py-0.5 flex items-center justify-center gap-1.5">
                <span data-testid="heart-rate-value" class="text-3xl font-black text-rose-500 font-mono tracking-tight">{{ $pulse ?? '—' }}</span>
                <span class="material-symbols-outlined text-[18px] text-rose-500 animate-pulse">favorite</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-medium block">نبضة / دقيقة</span>
        </div>
    </div>

    <!-- هوامش سياق القياس -->
    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/40 text-[10px] text-clinic-muted flex items-center justify-between">
        <div class="flex items-center gap-1.5 truncate">
            <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">info</span>
            <span class="truncate">{{ $context }}</span>
        </div>
        @if (!empty($latest['device']))<span class="font-mono text-clinic-primary font-bold shrink-0">{{ $latest['device'] }}</span>@endif
    </div>

    <!-- أزرار الإجراء السريعة المتطابقة (تسجيل قياس + إرشادات القياس) -->
    <div class="grid grid-cols-1 gap-2.5 pt-1 border-t border-clinic-border/60">
        <button type="button" 
                onclick="window.openLogReadingModal && window.openLogReadingModal()"
                class="h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>تسجيل قياس جديد</span>
        </button>

    </div>

</div>
