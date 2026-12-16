<header class="sticky top-0 z-50 backdrop-blur-md border-b lp-border transition-colors"
        :class="dark ? 'bg-[#0B1120]/85' : 'bg-[#F8FBFD]/85'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
        {{-- Brand Logo --}}
        <a href="#hero" class="flex items-center gap-3 shrink-0">
            @php($lpLogo = $settings['landing_logo_path'] ?? 'images/dlinic/Dlinic_Logo_Transparent.png')
            @php($lpLogoDark = $settings['landing_logo_dark_path'] ?? $settings['landing_logo_path'] ?? 'images/dlinic/Dlinic_Logo_Transparent.png')
            {{-- One logo per theme, picked by the class on <html> (only the visible one loads). --}}
            <img src="{{ asset(\App\Support\LandingImage::webp($lpLogo)) }}" {!! \App\Support\LandingImage::sizeAttributes($lpLogo) !!} loading="lazy" decoding="async"
                 alt="{{ $brandName }}" class="h-10 w-auto object-contain dark:hidden">
            <img src="{{ asset(\App\Support\LandingImage::webp($lpLogoDark)) }}" {!! \App\Support\LandingImage::sizeAttributes($lpLogoDark) !!} loading="lazy" decoding="async"
                 alt="{{ $brandName }}" class="h-10 w-auto object-contain bg-white/95 px-2.5 py-1 rounded-xl hidden dark:block">
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden lg:flex items-center gap-7 text-sm font-semibold">
            @if($sections['about']['visible'] ?? true)
                <a href="#about" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'فكرة المشروع' : 'About' }}</a>
            @endif
            @if($sections['features']['visible'] ?? true)
                <a href="#features" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'المميزات' : 'Features' }}</a>
            @endif
            @if($sections['screenshots']['visible'] ?? true)
                <a href="#screenshots" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'صور التطبيق' : 'Screenshots' }}</a>
            @endif
            @if($sections['packages']['visible'] ?? true)
                <a href="#packages" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'الباقات' : 'Plans' }}</a>
            @endif
            @if($sections['faq']['visible'] ?? true)
                <a href="#faq" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'الأسئلة الشائعة' : 'FAQ' }}</a>
            @endif
            @if($sections['contact']['visible'] ?? true)
                <a href="#contact" class="lp-text-muted hover:text-[var(--lp-primary)] transition">{{ $isAr ? 'تواصل معنا' : 'Contact' }}</a>
            @endif
        </nav>

        {{-- Controls: Theme Toggle, Language Switcher, Download CTA --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Dark / Light Toggle --}}
            <button type="button"
                    @click="toggleTheme()"
                    :aria-label="dark ? '{{ $isAr ? 'تفعيل الوضع النهاري' : 'Switch to Light Mode' }}' : '{{ $isAr ? 'تفعيل الوضع الليلي' : 'Switch to Dark Mode' }}'"
                    class="w-10 h-10 rounded-xl lp-card flex items-center justify-center hover:border-[var(--lp-primary)] transition cursor-pointer">
                <span x-show="!dark" class="material-symbols-outlined text-[20px] text-slate-700">dark_mode</span>
                <span x-show="dark" x-cloak class="material-symbols-outlined text-[20px] text-amber-400">light_mode</span>
            </button>

            {{-- Language Switcher --}}
            <a href="{{ route('landing.locale', $isAr ? 'en' : 'ar') }}"
               class="px-3 h-10 rounded-xl lp-card flex items-center gap-1.5 text-xs font-bold hover:border-[var(--lp-primary)] transition">
                <span class="material-symbols-outlined text-[18px] lp-text-primary">translate</span>
                <span>{{ $isAr ? 'EN' : 'عربي' }}</span>
            </a>

            <a href="{{ route('landing.join') }}"
               class="hidden sm:inline-flex items-center gap-1.5 px-4 h-10 rounded-xl lp-card border border-[var(--lp-primary)]/40 text-sm font-extrabold lp-text-primary hover:border-[var(--lp-primary)] transition">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
                <span>{{ $isAr ? 'انضم لنا' : 'Join Us' }}</span>
            </a>

            <a href="#download"
               class="hidden sm:inline-flex items-center gap-2 px-5 h-10 rounded-xl lp-btn-primary text-sm font-bold shadow-sm transition">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>{{ $txt('landing_hero_primary_cta', $isAr ? 'حمّل التطبيق' : 'Download') }}</span>
            </a>

            {{-- Mobile Menu Button --}}
            <button type="button" @click="mobileMenu = !mobileMenu"
                    aria-label="Menu"
                    class="lg:hidden w-10 h-10 rounded-xl lp-card flex items-center justify-center">
                <span class="material-symbols-outlined" x-text="mobileMenu ? 'close' : 'menu'">menu</span>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown Menu --}}
    <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden border-t lp-border px-4 py-4 space-y-3 lp-card">
        <a @click="mobileMenu = false" href="#about" class="block py-1.5 font-semibold">{{ $isAr ? 'فكرة المشروع' : 'About' }}</a>
        <a @click="mobileMenu = false" href="#features" class="block py-1.5 font-semibold">{{ $isAr ? 'المميزات' : 'Features' }}</a>
        <a @click="mobileMenu = false" href="#screenshots" class="block py-1.5 font-semibold">{{ $isAr ? 'صور التطبيق' : 'Screenshots' }}</a>
        <a @click="mobileMenu = false" href="#packages" class="block py-1.5 font-semibold">{{ $isAr ? 'الباقات' : 'Plans' }}</a>
        <a @click="mobileMenu = false" href="#faq" class="block py-1.5 font-semibold">{{ $isAr ? 'الأسئلة الشائعة' : 'FAQ' }}</a>
        <a @click="mobileMenu = false" href="#contact" class="block py-1.5 font-semibold">{{ $isAr ? 'تواصل معنا' : 'Contact' }}</a>
        <a @click="mobileMenu = false" href="{{ route('landing.join') }}" class="block text-center py-2.5 rounded-xl lp-card border border-[var(--lp-primary)]/40 lp-text-primary font-extrabold">{{ $isAr ? 'انضم لنا — تجربة مجانية 7 أيام' : 'Join Us — 7-Day Free Trial' }}</a>
        <a @click="mobileMenu = false" href="#download" class="block text-center py-2.5 rounded-xl lp-btn-primary font-bold">{{ $txt('landing_hero_primary_cta') }}</a>
    </div>
</header>
