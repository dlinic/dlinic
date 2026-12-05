<section id="cta" class="py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl p-8 sm:p-14 text-center text-white shadow-xl relative overflow-hidden"
             style="background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));">
            <div class="relative z-10 max-w-2xl mx-auto space-y-5">
                <h2 class="text-2xl sm:text-4xl font-extrabold">{{ $txt('landing_cta_title') }}</h2>
                <p class="text-white/90 text-base sm:text-lg">{{ $txt('landing_cta_subtitle') }}</p>

                <div class="flex flex-wrap items-center justify-center gap-4 pt-3">
                    @if(($settings['landing_google_play_enabled'] ?? '1') == '1' && !empty($settings['landing_google_play_url']))
                        <a href="{{ $settings['landing_google_play_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-3 px-6 py-3 rounded-2xl bg-white text-slate-900 font-bold text-sm hover:scale-[1.03] transition shadow-lg">
                            <span class="material-symbols-outlined">shop</span>
                            <span>Google Play</span>
                        </a>
                    @endif
                    @if(($settings['landing_app_store_enabled'] ?? '1') == '1' && !empty($settings['landing_app_store_url']))
                        <a href="{{ $settings['landing_app_store_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-3 px-6 py-3 rounded-2xl bg-slate-900 text-white font-bold text-sm hover:scale-[1.03] transition shadow-lg">
                            <span class="material-symbols-outlined">phone_iphone</span>
                            <span>App Store</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
