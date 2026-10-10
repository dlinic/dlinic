@php
    $services = [
        [
            'name' => 'كشف عيادة',
            'sub' => 'Clinic',
            'icon' => 'calendar_month',
            'bg' => 'bg-blue-50/80 dark:bg-blue-950/40',
            'border' => 'border-blue-100 dark:border-blue-900/50',
            'iconColor' => 'text-[#0875D1]',
            'url' => '/mobile/booking',
        ],
        [
            'name' => 'استشارة فيديو',
            'sub' => 'Online',
            'icon' => 'videocam',
            'bg' => 'bg-teal-50/80 dark:bg-teal-950/40',
            'border' => 'border-teal-100 dark:border-teal-900/50',
            'iconColor' => 'text-[#00A6B5]',
            'url' => '/mobile/telehealth/video-call',
        ],
        [
            'name' => 'روشتاتي',
            'sub' => 'Rx',
            'icon' => 'prescriptions',
            'bg' => 'bg-blue-50/80 dark:bg-blue-950/40',
            'border' => 'border-blue-100 dark:border-blue-900/50',
            'iconColor' => 'text-[#0875D1]',
            'url' => '/mobile/profile',
        ],
        [
            'name' => 'الفحوصات',
            'sub' => 'Lab',
            'icon' => 'biotech',
            'bg' => 'bg-blue-50/80 dark:bg-blue-950/40',
            'border' => 'border-blue-100 dark:border-blue-900/50',
            'iconColor' => 'text-[#0875D1]',
            'url' => '/mobile/reports',
        ],
        [
            'name' => 'المزيد',
            'sub' => 'More',
            'icon' => 'more_horiz',
            'bg' => 'bg-slate-50 dark:bg-slate-800/60',
            'border' => 'border-slate-200 dark:border-slate-700',
            'iconColor' => 'text-dlinic-muted',
            'url' => '/mobile/services',
        ],
    ];
@endphp

<section class="space-y-2 select-none">
    <div class="flex items-center justify-between gap-2 overflow-x-auto hide-scrollbar py-1">
        @foreach ($services as $item)
            <a href="{{ $item['url'] }}" 
               class="flex flex-col items-center gap-2 flex-1 min-w-[62px] group cursor-pointer active:scale-95 transition-transform">
                <!-- Squircle Icon Container Matching Mockup -->
                <div class="w-14 h-14 rounded-2xl {{ $item['bg'] }} border {{ $item['border'] }} group-hover:border-[#0875D1]/50 group-hover:shadow-sm flex items-center justify-center transition-all shadow-2xs">
                    <span class="material-symbols-outlined text-[26px] {{ $item['iconColor'] }} group-hover:scale-110 transition-transform">
                        {{ $item['icon'] }}
                    </span>
                </div>
                <!-- Label -->
                <span class="text-[11px] font-bold text-dlinic-text group-hover:text-[#0875D1] transition-colors text-center leading-tight">
                    {{ $item['name'] }}
                </span>
            </a>
        @endforeach
    </div>
</section>
