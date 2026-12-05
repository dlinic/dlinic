@if($items['faq']->isNotEmpty())
<section id="faq" class="py-24">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-4 space-y-4 lg:sticky lg:top-28">
                <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                      style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                    {{ $isAr ? 'استفسارات شائعة' : 'Support & FAQ' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-black leading-tight">{{ $txt('landing_faq_title') }}</h2>
                <p class="lp-text-muted text-sm sm:text-base leading-relaxed">{{ $txt('landing_faq_subtitle') }}</p>
                <a href="#contact" class="inline-flex items-center gap-2 text-sm font-extrabold lp-text-primary hover:underline pt-2">
                    <span>{{ $isAr ? 'لديك سؤال آخر؟ تواصل معنا' : 'Still have questions? Contact us' }}</span>
                    <span class="material-symbols-outlined text-[18px]">{{ $isAr ? 'arrow_back' : 'arrow_forward' }}</span>
                </a>
            </div>

            <div class="lg:col-span-8 space-y-3.5" x-data="{ openId: {{ $items['faq']->first()->id }} }">
                @foreach($items['faq'] as $faq)
                    <div class="lp-card rounded-2xl overflow-hidden transition"
                         :class="openId === {{ $faq->id }} ? 'border-[var(--lp-primary)] shadow-md' : 'shadow-sm'">
                        <button type="button"
                                @click="openId = (openId === {{ $faq->id }} ? null : {{ $faq->id }})"
                                :aria-expanded="openId === {{ $faq->id }}"
                                class="w-full px-6 py-5 flex items-center justify-between gap-4 text-{{ $isAr ? 'right' : 'left' }} font-extrabold cursor-pointer">
                            <span>{{ $faq->localizedTitle($locale) }}</span>
                            <span class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition"
                                  :class="openId === {{ $faq->id }} ? 'lp-btn-primary' : 'lp-surface-alt'">
                                <span class="material-symbols-outlined text-[18px] transition-transform duration-200"
                                      :class="openId === {{ $faq->id }} ? 'rotate-180' : ''">expand_more</span>
                            </span>
                        </button>
                        <div x-show="openId === {{ $faq->id }}" x-collapse x-cloak
                             class="px-6 pb-5 text-sm lp-text-muted leading-relaxed border-t lp-border pt-4">
                            {{ $faq->localizedDescription($locale) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif
