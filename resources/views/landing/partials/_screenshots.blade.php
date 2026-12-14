@if($items['screenshot']->isNotEmpty())
<section id="screenshots"
         x-data="{ previewDark: dark }"
         x-effect="previewDark = dark"
         class="py-24 bg-gradient-to-br from-[#062B63] via-[#0B2247] to-[#081226] text-white relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 opacity-20">
        <div class="absolute top-0 left-1/4 w-96 h-96 rounded-full blur-3xl" style="background: var(--lp-accent);"></div>
        <div class="absolute bottom-0 right-1/4 w-96 h-96 rounded-full blur-3xl" style="background: var(--lp-primary);"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14">
            <div class="max-w-2xl space-y-3">
                <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold bg-white/10 text-sky-300 border border-white/15">
                    {{ $isAr ? 'جولة مرئية حقيقية' : 'Real App Interface' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-black text-white">{{ $txt('landing_screenshots_title') }}</h2>
                <p class="text-slate-300">{{ $txt('landing_screenshots_subtitle') }}</p>
            </div>

            {{-- Local Light / Dark Screen Preview Switcher --}}
            <div class="inline-flex p-1 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md self-start md:self-auto">
                <button type="button" @click="previewDark = false"
                        :class="!previewDark ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-200 hover:text-white'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">light_mode</span>
                    <span>{{ $isAr ? 'الوضع النهاري' : 'Light UI' }}</span>
                </button>
                <button type="button" @click="previewDark = true"
                        :class="previewDark ? 'bg-sky-500 text-white shadow-sm' : 'text-slate-200 hover:text-white'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">dark_mode</span>
                    <span>{{ $isAr ? 'الوضع الليلي' : 'Dark UI' }}</span>
                </button>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-7">
            @foreach($items['screenshot'] as $idx => $shot)
                <div data-reveal="scale" style="transition-delay: {{ $idx * 100 }}ms" class="rounded-3xl p-5 bg-white/[0.06] border border-white/10 backdrop-blur-md flex flex-col items-center text-center hover:bg-white/[0.1] hover:-translate-y-2 transition duration-300 {{ $idx % 2 === 0 ? 'lp-float' : 'lp-float-delay' }}">
                    <div class="w-full max-w-[215px] rounded-[2rem] p-2 bg-slate-950 border-[4px] border-slate-800 shadow-2xl mb-5">
                        <div class="rounded-[1.5rem] overflow-hidden aspect-[9/19.5] bg-slate-900">
                            @if($shot->image_path)
                                <img x-show="!previewDark"
                                     src="{{ asset(\App\Support\LandingImage::webp($shot->image_path)) }}"
                                     alt="{{ $shot->localizedTitle($locale) }}"
                                     width="780" height="1688" loading="lazy" decoding="async"
                                     class="w-full h-full object-cover object-top">
                            @endif
                            @if($shot->image_path_dark || $shot->image_path)
                                <img x-show="previewDark" x-cloak
                                     src="{{ asset(\App\Support\LandingImage::webp($shot->image_path_dark ?: $shot->image_path)) }}"
                                     alt="{{ $shot->localizedTitle($locale) }}"
                                     width="780" height="1688" loading="lazy" decoding="async"
                                     class="w-full h-full object-cover object-top">
                            @endif
                        </div>
                    </div>
                    <h3 class="font-extrabold text-base text-white mb-1">{{ $shot->localizedTitle($locale) }}</h3>
                    @if($shot->localizedDescription($locale))
                        <p class="text-xs text-slate-300 leading-relaxed">{{ $shot->localizedDescription($locale) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
