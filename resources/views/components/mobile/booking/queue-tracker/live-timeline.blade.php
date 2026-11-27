@props([
    'recentHistory' => [],
    'myTurn' => null,
    'currentTurn' => null,
])

{{--
    ==============================================================================
    🌟 Live Queue Timeline & Patient Turn Log (1px Border strictly)
    ==============================================================================
--}}
<div class="space-y-2.5 select-none text-start">
    <div class="flex items-center justify-between px-1">
        <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
            <span>{{ __('mobile.booking.queue_comp.today_cases_log') }}</span>
        </h5>
        <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.booking.queue_comp.recorded_data') }}</span>
    </div>

    <div class="bg-clinic-card rounded-3xl border border-clinic-border/80 divide-y divide-clinic-border/50 shadow-xs overflow-hidden">
        @forelse ($recentHistory as $item)
            @php
                $isCurrent = ((int)$item['turn'] === (int)$currentTurn);
                $isMine = ((int)$item['turn'] === (int)$myTurn);
            @endphp
            <div
                class="p-3.5 flex items-center justify-between text-xs transition-colors {{ $isCurrent ? 'bg-emerald-500/5' : ($isMine ? 'bg-clinic-primary-soft/40' : 'hover:bg-clinic-bg-subtle/50') }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span
                        class="w-7 h-7 rounded-xl {{ $isCurrent ? 'bg-emerald-500 text-white shadow-2xs' : ($isMine ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-bg-subtle text-clinic-primary border border-clinic-border/60') }} font-mono font-black flex items-center justify-center text-xs shrink-0">
                        #{{ $item['turn'] }}
                    </span>
                    <div class="min-w-0">
                        <span
                            class="font-bold text-clinic-text text-xs block truncate {{ $isCurrent ? 'text-emerald-700 dark:text-emerald-300 font-black' : ($isMine ? 'text-clinic-primary font-black' : '') }}">
                            {{ $item['status'] }}
                        </span>
                        @if ($isCurrent)
                            <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold block">{{ __('mobile.booking.queue_comp.currently_in_exam') }}</span>
                        @elseif ($isMine)
                            <span class="text-[9px] text-clinic-primary font-bold block">{{ __('mobile.booking.queue_comp.your_wait_position') }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0 text-end dir-ltr">
                    @if ($isCurrent)
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                    @endif
                    <span class="text-[10px] text-clinic-muted font-mono font-bold">{{ $item['time'] }}</span>
                </div>
            </div>
        @empty
            <div class="p-4 text-center text-xs text-clinic-muted space-y-1">
                <span class="material-symbols-outlined text-2xl text-clinic-muted block mx-auto">history_toggle_off</span>
                <span>{{ __('mobile.booking.queue_comp.no_queue_records') }}</span>
            </div>
        @endforelse
    </div>
</div>
