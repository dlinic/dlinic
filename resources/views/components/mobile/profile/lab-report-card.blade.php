@props([
    'report' => []
])

@php
    $colorBg = match($report['color'] ?? 'blue') {
        'purple' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
        'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        'amber' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        default => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
    };
@endphp

<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden group hover:border-clinic-primary/40 transition-colors">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl {{ $colorBg }} flex items-center justify-center shrink-0 border">
                <span class="material-symbols-outlined text-[20px]">{{ $report['icon'] ?? 'science' }}</span>
            </div>
            <div class="space-y-0.5 min-w-0">
                <h4 class="text-xs font-black text-clinic-text truncate">{{ $report['title'] }}</h4>
                <p class="text-[10px] text-clinic-muted font-medium">{{ $report['lab_name'] }} • <span class="text-clinic-text font-bold">{{ $report['date'] }}</span></p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-md {{ $colorBg }} border shrink-0">
            {{ $report['status'] }}
        </span>
    </div>

    <!-- شريط التفاصيل السفلي والتحميل -->
    <div class="pt-2.5 border-t border-clinic-border/60 flex items-center justify-between text-[10px] text-clinic-muted font-mono font-medium">
        <div class="flex items-center gap-2">
            <span class="px-1.5 py-0.2 rounded bg-clinic-bg-subtle border border-clinic-border text-clinic-text font-bold">{{ $report['file_type'] }}</span>
            <span dir="ltr">{{ $report['file_size'] }}</span>
            <span>•</span>
            <span>{{ $report['id'] }}</span>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text border border-clinic-border flex items-center justify-center transition-colors cursor-pointer" title="{{ __('mobile.profile.components.preview_title_short') }}">
                <span class="material-symbols-outlined text-[14px]">visibility</span>
            </button>
            <button type="button" class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white flex items-center justify-center transition-colors cursor-pointer" title="{{ __('mobile.profile.components.download_title_short') }}">
                <span class="material-symbols-outlined text-[14px]">download</span>
            </button>
        </div>
    </div>
</div>
