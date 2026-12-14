<section id="cta" class="py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div data-reveal="scale"
             class="relative rounded-[2.5rem] p-8 sm:p-12 lg:p-16 overflow-hidden shadow-2xl border border-white/15 lp-gradient-animate text-white"
             style="background: linear-gradient(125deg, #062B63 0%, #0875D1 45%, #008A96 100%);">
            {{-- Animated Decorative Orbs, Dot Grid & EKG Pulse --}}
            <div class="pointer-events-none absolute inset-0 opacity-15 lp-dot-grid"></div>
            <div class="pointer-events-none absolute -top-28 -right-24 w-80 h-80 rounded-full bg-sky-400/35 blur-3xl lp-orb"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-24 w-80 h-80 rounded-full bg-teal-300/30 blur-3xl lp-orb-delay"></div>

            <svg class="pointer-events-none absolute bottom-6 inset-x-0 w-full h-16 opacity-15" viewBox="0 0 1200 80" fill="none" preserveAspectRatio="none">
                <path class="lp-ekg-path"
                      d="M0 40 H360 L385 15 L405 68 L425 8 L445 62 L465 40 H760 L785 15 L805 68 L825 8 L845 62 L865 40 H1200"
                      stroke="#7DD3FC" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            <div class="relative z-10 grid lg:grid-cols-12 gap-10 items-center">
                {{-- Text & Store Buttons --}}
                <div class="lg:col-span-7 space-y-5 text-center lg:text-{{ $isAr ? 'right' : 'left' }}">
                    @php
                        // Name only the stores the admin turned on (admin → landing page → download links).
                        $ctaHasAndroid = ($settings['landing_google_play_enabled'] ?? '0') == '1' && !empty($settings['landing_google_play_url']);
                        $ctaHasIos = ($settings['landing_app_store_enabled'] ?? '0') == '1' && !empty($settings['landing_app_store_url']);
                        $ctaBadge = match (true) {
                            $ctaHasAndroid && $ctaHasIos => $isAr ? 'متاح مجاناً الآن على أندرويد وآيفون' : 'Available Free on Android & iOS',
                            $ctaHasAndroid => $isAr ? 'متاح مجاناً الآن على أندرويد' : 'Available Free on Android',
                            $ctaHasIos => $isAr ? 'متاح مجاناً الآن على آيفون' : 'Available Free on iOS',
                            default => null,
                        };
                    @endphp
                    @if ($ctaBadge)
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-extrabold bg-white/15 border border-white/25 text-sky-100 backdrop-blur-md">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>{{ $ctaBadge }}</span>
                    </div>
                    @endif

                    <h2 class="text-3xl sm:text-4xl lg:text-[2.65rem] font-black leading-tight text-white">
                        {{ $txt('landing_cta_title') }}
                    </h2>

                    <p class="text-sky-100/90 text-base sm:text-lg leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        {{ $txt('landing_cta_subtitle') }}
                    </p>

                    {{-- Quick Highlights --}}
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 text-xs sm:text-sm font-bold text-sky-100 pt-1">
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px] text-emerald-300">check_circle</span>{{ $isAr ? 'حجز فوري' : 'Instant Booking' }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px] text-emerald-300">check_circle</span>{{ $isAr ? 'تتبع الدور لحظياً' : 'Live Queue' }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px] text-emerald-300">check_circle</span>{{ $isAr ? 'استشارات مرئية' : 'Video Visits' }}</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 pt-3">
                        @if(($settings['landing_google_play_enabled'] ?? '1') == '1' && !empty($settings['landing_google_play_url']))
                            <a href="{{ $settings['landing_google_play_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-3 px-6 py-4 rounded-2xl bg-white text-[#0B172A] hover:-translate-y-1 transition shadow-xl lp-shimmer">
                                <svg class="w-7 h-7 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M3.61 1.814L13.793 12 3.61 22.186a.996.996 0 0 1-.61-.92V2.734a1 1 0 0 1 .61-.92zm10.89 10.893l2.302 2.302-10.937 6.333 8.635-8.635zm3.199-3.198l2.807 1.626a1 1 0 0 1 0 1.73l-2.808 1.626L15.206 12l2.493-2.491zM5.864 2.658L16.8 8.99l-2.302 2.302-8.634-8.634z"/>
                                </svg>
                                <div class="text-{{ $isAr ? 'right' : 'left' }} leading-tight">
                                    <div class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">{{ $isAr ? 'متوفر على' : 'Get it on' }}</div>
                                    <div class="text-base font-black">Google Play</div>
                                </div>
                            </a>
                        @endif

                        @if(($settings['landing_app_store_enabled'] ?? '1') == '1' && !empty($settings['landing_app_store_url']))
                            <a href="{{ $settings['landing_app_store_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-3 px-6 py-4 rounded-2xl bg-[#0B172A] text-white border border-white/20 hover:-translate-y-1 transition shadow-xl">
                                <svg class="w-7 h-7 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/>
                                </svg>
                                <div class="text-{{ $isAr ? 'right' : 'left' }} leading-tight">
                                    <div class="text-[10px] text-slate-300 font-bold uppercase tracking-wider">{{ $isAr ? 'حمّله من' : 'Download on the' }}</div>
                                    <div class="text-base font-black">App Store</div>
                                </div>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Floating Interactive App Showcase Card --}}
                <div class="lg:col-span-5 flex justify-center">
                    <div class="relative w-full max-w-sm">
                        <div class="lp-float rounded-3xl p-6 bg-white/10 border border-white/20 backdrop-blur-xl shadow-2xl space-y-5">
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-2xl bg-white p-2.5 shadow-lg shrink-0">
                                    <img src="{{ asset(\App\Support\LandingImage::webp('images/dlinic/Dlinic_Symbol_Transparent.png')) }}" alt="{{ $brandName }}" width="1103" height="727" loading="lazy" decoding="async" class="w-full h-full object-contain">
                                </div>
                                <div>
                                    <div class="font-black text-lg text-white">{{ $brandName }}</div>
                                    <div class="text-xs text-sky-200">{{ $isAr ? 'تجربة طبية متكاملة' : 'Smart Healthcare App' }}</div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div class="rounded-2xl p-3 bg-white/10 border border-white/15">
                                    <span class="material-symbols-outlined text-sky-300 mb-1 block">qr_code_scanner</span>
                                    <div class="font-bold text-white">{{ $isAr ? 'ربط سريع بـ QR' : 'Instant QR Join' }}</div>
                                </div>
                                <div class="rounded-2xl p-3 bg-white/10 border border-white/15">
                                    <span class="material-symbols-outlined text-teal-300 mb-1 block">notifications_active</span>
                                    <div class="font-bold text-white">{{ $isAr ? 'تنبيهات الدور' : 'Live Queue Alerts' }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Floating Mini Badge --}}
                        <div class="hidden sm:flex items-center gap-2 px-4 py-2 rounded-2xl bg-white text-[#0B172A] shadow-xl absolute -bottom-4 {{ $isAr ? '-left-4' : '-right-4' }} lp-float-delay text-xs font-extrabold">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>{{ $isAr ? 'تحديثات لحظية 24/7' : 'Real-Time Sync 24/7' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
