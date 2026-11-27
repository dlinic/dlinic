@props([
    'stats' => []
])

@php
    $items = [
        [
            'label' => $stats[0]['label'] ?? __('mobile.profile.components.stats_visits'),
            'value' => $stats[0]['value'] ?? '0',
            'status' => $stats[0]['status'] ?? __('mobile.profile.components.no_data'),
            'icon' => 'calendar_month',
            'url' => route('mobile.appointments'),
            'iconBg' => 'bg-clinic-primary-soft text-clinic-primary',
            'borderHover' => 'hover:border-clinic-primary/40',
        ],
        [
            'label' => $stats[1]['label'] ?? __('mobile.profile.components.stats_rx'),
            'value' => $stats[1]['value'] ?? '0',
            'status' => $stats[1]['status'] ?? __('mobile.profile.components.no_data'),
            'icon' => 'prescriptions',
            'url' => '/mobile/profile/prescriptions',
            'iconBg' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            'borderHover' => 'hover:border-emerald-500/40',
        ],
        [
            'label' => $stats[2]['label'] ?? __('mobile.profile.components.stats_reports'),
            'value' => $stats[2]['value'] ?? '0',
            'status' => $stats[2]['status'] ?? __('mobile.profile.components.no_data'),
            'icon' => 'description',
            'url' => '/mobile/profile/lab-reports',
            'iconBg' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
            'borderHover' => 'hover:border-purple-500/40',
        ],
    ];
@endphp

    <!-- 🌟 3 Separate Patient Summary Cards -->
<div class="grid grid-cols-3 gap-2.5 text-center">
    @foreach ($items as $item)
        <a href="{{ $item['url'] }}"
           class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs {{ $item['borderHover'] }} flex flex-col items-center justify-center space-y-1.5 transition-all active:scale-[0.97] group cursor-pointer">
            <div class="w-8 h-8 rounded-xl {{ $item['iconBg'] }} flex items-center justify-center group-hover:scale-110 transition-transform shrink-0">
                <span class="material-symbols-outlined text-[18px]">{{ $item['icon'] }}</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-base font-black text-clinic-text font-mono block leading-none">{{ $item['value'] }}</span>
                <span class="text-[11px] font-black text-clinic-text block">{{ $item['label'] }}</span>
                <span class="text-[9px] text-clinic-muted font-medium block">{{ $item['status'] }}</span>
            </div>
        </a>
    @endforeach
</div>
