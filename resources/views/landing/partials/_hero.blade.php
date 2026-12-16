<section id="hero" class="relative overflow-hidden pt-14 pb-24 lg:pt-20 lg:pb-32 lp-dot-grid">
    {{-- Ambient Radial Glows --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="lp-orb absolute -top-28 {{ $isAr ? '-left-28' : '-right-28' }} w-[520px] h-[520px] rounded-full opacity-20 blur-3xl"
             style="background: radial-gradient(circle, var(--lp-primary), transparent 68%);"></div>
        <div class="lp-orb-delay absolute -bottom-24 {{ $isAr ? '-right-24' : '-left-24' }} w-[460px] h-[460px] rounded-full opacity-15 blur-3xl"
             style="background: radial-gradient(circle, var(--lp-accent), transparent 68%);"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-12 gap-12 lg:gap-10 items-center">
            {{-- Text & Store Badges --}}
            <div class="lg:col-span-7 space-y-6 text-center lg:text-{{ $isAr ? 'right' : 'left' }}">
                @if($txt('landing_hero_badge'))
                    <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold lp-card shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full animate-pulse" style="background-color: var(--lp-accent);"></span>
                        <span class="lp-text-primary">{{ $txt('landing_hero_badge') }}</span>
                    </div>
                @endif

                <h1 class="text-3xl sm:text-5xl lg:text-[3.4rem] font-black leading-[1.18] tracking-tight">
                    {{ $txt('landing_hero_title') }}
                </h1>

                <p class="text-base sm:text-lg lp-text-muted leading-relaxed max-w-2xl mx-auto lg:mx-0">
                    {{ $txt('landing_hero_subtitle') }}
                </p>

                {{-- Google Play & App Store Badges --}}
                <div id="download" class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5 pt-2">
                    @if(($settings['landing_google_play_enabled'] ?? '1') == '1' && !empty($settings['landing_google_play_url']))
                        <a href="{{ $settings['landing_google_play_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-3 px-6 py-3.5 rounded-2xl bg-[#0B172A] dark:bg-white text-white dark:text-[#0B172A] hover:-translate-y-0.5 transition shadow-xl shadow-slate-900/15">
                            <svg class="w-7 h-7 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M3.61 1.814L13.793 12 3.61 22.186a.996.996 0 0 1-.61-.92V2.734a1 1 0 0 1 .61-.92zm10.89 10.893l2.302 2.302-10.937 6.333 8.635-8.635zm3.199-3.198l2.807 1.626a1 1 0 0 1 0 1.73l-2.808 1.626L15.206 12l2.493-2.491zM5.864 2.658L16.8 8.99l-2.302 2.302-8.634-8.634z"/>
                            </svg>
                            <div class="text-{{ $isAr ? 'right' : 'left' }} leading-tight">
                                <div class="text-[10px] opacity-75 uppercase tracking-wider">{{ $isAr ? 'متوفر على' : 'Get it on' }}</div>
                                <div class="text-sm font-extrabold">Google Play</div>
                            </div>
                        </a>
                    @endif

                    @if(($settings['landing_app_store_enabled'] ?? '1') == '1' && !empty($settings['landing_app_store_url']))
                        <a href="{{ $settings['landing_app_store_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-3 px-6 py-3.5 rounded-2xl bg-[#0B172A] dark:bg-white text-white dark:text-[#0B172A] hover:-translate-y-0.5 transition shadow-xl shadow-slate-900/15">
                            <svg class="w-7 h-7 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/>
                            </svg>
                            <div class="text-{{ $isAr ? 'right' : 'left' }} leading-tight">
                                <div class="text-[10px] opacity-75 uppercase tracking-wider">{{ $isAr ? 'حمّله من' : 'Download on the' }}</div>
                                <div class="text-sm font-extrabold">App Store</div>
                            </div>
                        </a>
                    @endif

                    @if(($settings['landing_direct_apk_enabled'] ?? '0') == '1' && !empty($settings['landing_direct_apk_url']))
                        <a href="{{ $settings['landing_direct_apk_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-5 py-3.5 rounded-2xl lp-card font-bold text-sm hover:border-[var(--lp-primary)] transition">
                            <span class="material-symbols-outlined text-[20px] lp-text-primary">android</span>
                            <span>{{ $isAr ? 'تحميل APK مباشر' : 'Direct APK' }}</span>
                        </a>
                    @endif
                </div>

                {{-- Secondary CTA & Official Email --}}
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 pt-3 text-sm">
                    <a href="{{ route('landing.join') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl lp-btn-primary font-extrabold shadow-md hover:shadow-lg transition">
                        <span class="material-symbols-outlined text-[19px]">rocket_launch</span>
                        <span>{{ $isAr ? 'انضم لنا • جرّب مجاناً 7 أيام' : 'Join Us • 7-Day Free Trial' }}</span>
                    </a>

                    <a href="#features" class="inline-flex items-center gap-1.5 font-extrabold lp-text-primary hover:underline">
                        <span>{{ $txt('landing_hero_secondary_cta', $isAr ? 'استكشف المميزات' : 'Explore Features') }}</span>
                        <span class="material-symbols-outlined text-[18px]">{{ $isAr ? 'arrow_back' : 'arrow_forward' }}</span>
                    </a>

                    @if(!empty($settings['landing_contact_email']))
                        <a href="mailto:{{ $settings['landing_contact_email'] }}"
                           class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl lp-card lp-text-muted hover:text-[var(--lp-primary)] transition" dir="ltr">
                            <span class="material-symbols-outlined text-[18px] lp-text-accent">mail</span>
                            <span class="font-semibold">{{ $settings['landing_contact_email'] }}</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Phone Mockup Preview --}}
            <div class="lg:col-span-5 flex justify-center">
                <div class="relative w-[290px] sm:w-[320px]">
                    <div class="absolute -inset-6 rounded-full opacity-25 blur-2xl pointer-events-none"
                         style="background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));"></div>

                    <div class="relative rounded-[2.8rem] p-3 bg-[#0B172A] shadow-2xl border-[6px] border-slate-800 lp-float">
                        <div class="w-24 h-5 bg-[#0B172A] rounded-b-2xl mx-auto absolute top-3 left-1/2 -translate-x-1/2 z-10"></div>
                        <div class="rounded-[2.1rem] overflow-hidden bg-white dark:bg-slate-950 aspect-[9/19.5]">
                            {{-- Light / dark copies: the theme class on <html> hides one before the page
                                 paints, and a hidden lazy image is never downloaded, so only one loads. --}}
                            <img src="{{ asset(\App\Support\LandingImage::webp($settings['landing_hero_image_light'] ?? 'images/landing/screenshots/onboarding-light.png')) }}"
                                 alt="{{ $brandName }} Light UI"
                                 width="780" height="1688" loading="lazy" fetchpriority="high" decoding="async"
                                 class="w-full h-full object-cover object-top dark:hidden">
                            <img src="{{ asset(\App\Support\LandingImage::webp($settings['landing_hero_image_dark'] ?? $settings['landing_hero_image_light'] ?? 'images/landing/screenshots/onboarding-dark.png')) }}"
                                 alt="{{ $brandName }} Dark UI"
                                 width="780" height="1688" loading="lazy" fetchpriority="high" decoding="async"
                                 class="w-full h-full object-cover object-top hidden dark:block">
                        </div>
                    </div>

                    {{-- Floating Top Card --}}
                    <div class="hidden sm:flex items-center gap-2.5 px-4 py-2.5 rounded-2xl lp-card shadow-xl absolute top-10 {{ $isAr ? '-left-10' : '-right-10' }} lp-float-delay">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-white" style="background-color: var(--lp-primary);">
                            <span class="material-symbols-outlined text-[20px]">event_available</span>
                        </span>
                        <div class="text-xs">
                            <div class="font-extrabold">{{ $isAr ? 'حجز وتأكيد فوري' : 'Instant Booking' }}</div>
                            <div class="lp-text-muted">{{ $isAr ? 'تتبع الدور لحظياً' : 'Live queue tracking' }}</div>
                        </div>
                    </div>

                    {{-- Floating Bottom Card --}}
                    <div class="hidden sm:flex items-center gap-2.5 px-4 py-2.5 rounded-2xl lp-card shadow-xl absolute -bottom-4 {{ $isAr ? '-right-8' : '-left-8' }} lp-float">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-white" style="background-color: var(--lp-accent);">
                            <span class="material-symbols-outlined text-[20px]">contrast</span>
                        </span>
                        <div class="text-xs">
                            <div class="font-extrabold">{{ $isAr ? 'وضع نهاري وليلي' : 'Light & Dark UI' }}</div>
                            <div class="lp-text-muted">{{ $isAr ? 'جرّب التبديل بالأعلى' : 'Toggle theme above' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
