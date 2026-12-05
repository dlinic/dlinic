@if($items['stat']->isNotEmpty())
<section id="stats" class="relative z-20 -mt-10 pb-14">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="lp-card rounded-3xl p-6 sm:p-8 shadow-xl">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-0 lg:divide-x {{ $isAr ? 'lg:divide-x-reverse' : '' }} lp-border">
                @foreach($items['stat'] as $stat)
                    <div class="flex flex-col items-center text-center px-3 py-2">
                        @if($stat->icon)
                            <div class="w-11 h-11 rounded-2xl mb-3 flex items-center justify-center"
                                 style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                                <span class="material-symbols-outlined text-[22px]">{{ $stat->icon }}</span>
                            </div>
                        @endif
                        <div class="text-3xl sm:text-4xl font-black lp-gradient-text" dir="ltr" data-counter="{{ $stat->localizedTitle($locale) }}">
                            {{ $stat->localizedTitle($locale) }}
                        </div>
                        <div class="text-xs sm:text-sm font-bold lp-text-muted mt-1">
                            {{ $stat->localizedSubtitle($locale) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif
