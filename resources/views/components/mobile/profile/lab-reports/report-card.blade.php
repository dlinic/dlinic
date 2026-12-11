@props([
    'report' => []
])

@php
    $rep = $report;
    $rawId = $rep['raw_id'] ?? (int) str_replace('LAB-', '', $rep['id'] ?? '0');
    $downloadUrl = !empty($rep['file_url']) ? $rep['file_url'] : route('mobile.profile.lab-reports.download', ['id' => $rawId]);
    $colorBg = 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20';
@endphp

<div class="lab-report-card-item bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden group hover:border-clinic-primary/40 transition-all text-start" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- الرأس: الأيقونة، الاسم، المعمل، والتاريخ -->
    <div class="flex items-start justify-between gap-2.5">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-10 h-10 rounded-2xl {{ $colorBg }} flex items-center justify-center shrink-0 border">
                <span class="material-symbols-outlined text-[20px]">science</span>
            </div>
            <div class="space-y-0.5 min-w-0">
                <h4 class="text-xs font-black text-clinic-text line-clamp-2 leading-relaxed">{{ $rep['title'] }}</h4>
                <p class="text-[10px] text-clinic-muted font-medium truncate">
                    <span class="font-bold text-clinic-text">{{ $rep['lab_name'] }}</span>
                </p>
                <div class="flex items-center gap-1.5 text-[9px] text-clinic-muted font-medium">
                    <span class="material-symbols-outlined text-[13px] text-clinic-primary">calendar_today</span>
                    <span>{{ __('mobile.profile.lab_exam_date_prefix') }} {{ $rep['date'] }}</span>
                </div>
            </div>
        </div>
        <div class="text-end shrink-0 space-y-0.5">
            <span class="text-[10px] font-mono font-bold text-clinic-primary block">{{ $rep['id'] }}</span>
            @if(!empty($rep['file_size']))
                <span class="text-[9px] font-mono text-clinic-muted block" dir="ltr">{{ $rep['file_size'] }}</span>
            @endif
        </div>
    </div>

    <!-- زر تحميل التقرير الطبي -->
    <div class="pt-1 border-t border-clinic-border/60">
        <a href="{{ $downloadUrl }}" 
           class="w-full bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer"
           download>
            <span class="material-symbols-outlined text-[16px]">download</span>
            <span>{{ __('mobile.profile.components.lab_download_report_en') }}</span>
        </a>
    </div>
</div>
