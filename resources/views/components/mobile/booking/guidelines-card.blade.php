@props([
    'guidelines' => ['instructions' => [], 'refund_policy' => null],
])

@php
    // The clinic's notes for a visit, and the online consultation's own; the booking page
    // shows the block that fits the chosen visit type.
    $blocks = [
        'in_clinic' => [
            'title' => __('mobile.booking.guidelines_card.title'),
            'instructions' => $guidelines['instructions'] ?? [],
            'refund_policy' => $guidelines['refund_policy'] ?? null,
        ],
        'video_call' => [
            'title' => __('mobile.booking.guidelines_card.online_title'),
            'instructions' => $guidelines['online']['instructions'] ?? [],
            'refund_policy' => $guidelines['online']['refund_policy'] ?? null,
        ],
    ];
@endphp

@foreach ($blocks as $type => $block)
<div data-guidelines-for="{{ $type }}" class="{{ $type === 'video_call' ? 'hidden ' : '' }}bg-blue-500/5 dark:bg-blue-950/20 border border-blue-500/20 rounded-2xl p-3.5 flex items-start gap-2.5 text-start shadow-2xs">
    <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">{{ $type === 'video_call' ? 'video_camera_front' : 'verified_user' }}</span>
    <div class="space-y-1.5 min-w-0">
        <h5 class="text-[11px] font-black text-clinic-text">{{ $block['title'] }}</h5>
        @if (! empty($block['instructions']))
            <ul class="text-[10px] text-clinic-muted leading-relaxed font-medium list-disc ps-4 space-y-0.5">
                @foreach ($block['instructions'] as $instruction)
                    <li>{{ $instruction }}</li>
                @endforeach
            </ul>
        @endif
        @if ($block['refund_policy'])
            <p class="text-[10px] text-clinic-muted leading-relaxed font-medium">{{ $block['refund_policy'] }}</p>
        @endif
    </div>
</div>
@endforeach
