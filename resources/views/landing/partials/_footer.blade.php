<footer class="bg-[#0B172A] text-slate-300 border-t border-slate-800 py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-12 gap-8 items-start">
            <div class="md:col-span-5 space-y-4">
                @php($lpFooterLogo = $settings['landing_logo_dark_path'] ?? $settings['landing_logo_path'] ?? 'images/dlinic/Dlinic_Logo_Transparent.png')
                <img src="{{ asset(\App\Support\LandingImage::webp($lpFooterLogo)) }}" {!! \App\Support\LandingImage::sizeAttributes($lpFooterLogo) !!}
                     loading="lazy" decoding="async" alt="{{ $brandName }}" class="h-10 w-auto bg-white/95 px-2.5 py-1 rounded-xl">
                <p class="text-sm text-slate-400 leading-relaxed max-w-sm">{{ $txt('landing_footer_about') }}</p>
            </div>

            <div class="md:col-span-4 space-y-2.5 text-sm">
                <div class="font-extrabold text-white mb-3">{{ $isAr ? 'روابط سريعة' : 'Quick Links' }}</div>
                <div class="flex flex-col gap-2 text-slate-400">
                    @if(!empty($settings['landing_privacy_url']))
                        <a href="{{ $settings['landing_privacy_url'] }}" class="hover:text-white transition">{{ $isAr ? 'سياسة الخصوصية' : 'Privacy Policy' }}</a>
                    @endif
                    @if(!empty($settings['landing_terms_url']))
                        <a href="{{ $settings['landing_terms_url'] }}" class="hover:text-white transition">{{ $isAr ? 'الشروط والأحكام' : 'Terms & Conditions' }}</a>
                    @endif
                    @if(!empty($settings['landing_refund_url']))
                        <a href="{{ $settings['landing_refund_url'] }}" class="hover:text-white transition">{{ $isAr ? 'سياسة الاسترداد' : 'Refund Policy' }}</a>
                    @endif
                    <a href="{{ route('admin.login') }}" class="hover:text-white transition">{{ $isAr ? 'بوابة الإدارة' : 'Admin Portal' }}</a>
                </div>
            </div>

            <div class="md:col-span-3 space-y-3">
                <div class="font-extrabold text-sm text-white">{{ $isAr ? 'تواصل معنا' : 'Connect' }}</div>
                @if(!empty($settings['landing_contact_email']))
                    <div>
                        <a href="mailto:{{ $settings['landing_contact_email'] }}" class="text-sm text-sky-400 hover:text-sky-300 font-semibold inline-block" dir="ltr">
                            {{ $settings['landing_contact_email'] }}
                        </a>
                    </div>
                @endif
                @if($items['social_link']->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($items['social_link'] as $social)
                            <a href="{{ $social->link_url ?: '#' }}" target="_blank" rel="noopener noreferrer"
                               title="{{ $social->localizedTitle($locale) }}"
                               class="w-9 h-9 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center hover:bg-white/20 transition text-white">
                                <span class="material-symbols-outlined text-[18px]">{{ $social->icon ?: 'link' }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="border-t border-slate-800 mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
            <div>{{ $txt('landing_footer_copyright') }}</div>
            <div>{{ $txt('landing_tagline') }}</div>
        </div>
    </div>
</footer>
