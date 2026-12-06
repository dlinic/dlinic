@if($items['step']->isNotEmpty())
<section id="steps" class="py-24">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                  style="background-color: color-mix(in srgb, var(--lp-accent) 14%, transparent); color: var(--lp-accent);">
                {{ $isAr ? 'كيف تبدأ؟' : 'Simple Onboarding' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black">{{ $txt('landing_steps_title') }}</h2>
            <p class="lp-text-muted">{{ $txt('landing_steps_subtitle') }}</p>
        </div>

        <div class="relative grid md:grid-cols-3 gap-8">
            {{-- Connector line on desktop --}}
            <div class="hidden md:block absolute top-11 left-16 right-16 h-0.5 border-t-2 border-dashed lp-border pointer-events-none"></div>

            @foreach($items['step'] as $idx => $step)
                <div data-reveal style="transition-delay: {{ $idx * 120 }}ms" class="relative lp-card lp-card-hover rounded-3xl p-8 text-center shadow-sm">
                    <div class="lp-icon-box w-16 h-16 rounded-2xl mx-auto mb-6 flex items-center justify-center text-white shadow-lg relative z-10 lp-pulse-glow"
                         style="background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));">
                        <span class="material-symbols-outlined text-[28px]">{{ $step->icon ?: 'check' }}</span>
                        <span class="absolute -top-2 {{ $isAr ? '-right-2' : '-left-2' }} w-7 h-7 rounded-full lp-card text-xs font-black flex items-center justify-center shadow" dir="ltr">
                            {{ $idx + 1 }}
                        </span>
                    </div>
                    <h3 class="text-lg font-extrabold mb-2">{{ $step->localizedTitle($locale) }}</h3>
                    <p class="text-sm lp-text-muted leading-relaxed">{{ $step->localizedDescription($locale) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
