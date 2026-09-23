@props([
    'report' => []
])

@php
    $rep = $report;
    $colorBg = match($rep['color'] ?? 'blue') {
        'purple' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
        'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        'amber' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        default => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
    };

    $filterType = match($rep['type'] ?? '') {
        'تحليل دم' => 'blood',
        'أشعة وموجات' => 'radiology',
        'رسم قلب' => 'ecg',
        default => 'other'
    };
@endphp

<div class="lab-report-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden group hover:border-clinic-primary/40 transition-all text-right"
     data-type="{{ $filterType }}"
     dir="rtl">
    
    <!-- الرأس: الأيقونة، الاسم، المعمل، والحالة -->
    <div class="flex items-start justify-between gap-2.5">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-10 h-10 rounded-2xl {{ $colorBg }} flex items-center justify-center shrink-0 border">
                <span class="material-symbols-outlined text-[20px]">{{ $rep['icon'] ?? 'science' }}</span>
            </div>
            <div class="space-y-0.5 min-w-0">
                <h4 class="text-xs font-black text-clinic-text line-clamp-2 leading-relaxed">{{ $rep['title'] }}</h4>
                <p class="text-[10px] text-clinic-muted font-medium truncate">
                    {{ $rep['lab_name'] }} • <span class="text-clinic-text font-bold">{{ $rep['date'] }}</span>
                </p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-lg {{ $colorBg }} border shrink-0">
            {{ $rep['status'] }}
        </span>
    </div>

    <!-- بطاقة تفاصيل المعاينة السريعة / القيم الرقمية إن وجدت -->
    <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 text-[11px] flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="text-[10px] text-clinic-muted font-bold">القسم:</span>
            <span class="font-bold text-clinic-text">{{ $rep['type'] }}</span>
        </div>
        <div class="flex items-center gap-1.5 font-mono text-[10px] text-clinic-muted">
            <span>{{ $rep['file_size'] }}</span>
            <span>•</span>
            <span class="font-bold text-clinic-primary">{{ $rep['id'] }}</span>
        </div>
    </div>

    <!-- شريط الإجراءات والتحميل والمعاينة -->
    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-2.5">
        <button type="button" 
                onclick="window.previewLabReport && window.previewLabReport('{{ $rep['id'] }}', '{{ $rep['title'] }}', '{{ $rep['preview_image_url'] ?? '' }}', '{{ $rep['lab_name'] }}', '{{ $rep['date'] }}', '{{ $rep['status'] }}')"
                class="flex-1 bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/25 text-xs font-black py-2.5 rounded-2xl transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">visibility</span>
            <span>معاينة التقرير</span>
        </button>

        <button type="button" 
                onclick="window.downloadLabReport && window.downloadLabReport('{{ $rep['id'] }}')"
                class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">download</span>
            <span>تحميل {{ $rep['file_type'] }}</span>
        </button>
    </div>
</div>
