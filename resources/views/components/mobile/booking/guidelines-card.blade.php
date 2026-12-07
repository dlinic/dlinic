@props([
    'guidelines' => ['instructions' => [], 'refund_policy' => null],
])

@php
    $instructions = $guidelines['instructions'] ?? [];
    $refundPolicy = $guidelines['refund_policy'] ?? null;
@endphp

<div class="bg-blue-500/5 dark:bg-blue-950/20 border border-blue-500/20 rounded-2xl p-3.5 flex items-start gap-2.5 text-start shadow-2xs">
    <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">verified_user</span>
    <div class="space-y-1.5 min-w-0">
        <h5 class="text-[11px] font-black text-clinic-text">{{ __('mobile.booking.guidelines_card.title') }}</h5>
        @if (! empty($instructions))
            <ul class="text-[10px] text-clinic-muted leading-relaxed font-medium list-disc ps-4 space-y-0.5">
                @foreach ($instructions as $instruction)
                    <li>{{ $instruction }}</li>
                @endforeach
            </ul>
        @endif
        @if ($refundPolicy)
            <p class="text-[10px] text-clinic-muted leading-relaxed font-medium">{{ $refundPolicy }}</p>
        @endif
    </div>
</div>
