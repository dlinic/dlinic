@php
    $dir = $isAr ? 'rtl' : 'ltr';
    $langSuffix = $isAr ? 'ar' : 'en';
    $txt = fn (string $key, string $fallback = ''): string => (string) ($settings["{$key}_{$langSuffix}"] ?? $settings["{$key}_ar"] ?? $fallback);
    $brandName = $txt('landing_brand_name', 'Dlinic');
    $metaTitle = $txt('landing_meta_title', $brandName);
    $metaDesc = $txt('landing_meta_description');
    $defaultTheme = ($settings['landing_default_theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">

    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    @php
        // The old default (a large transparent PNG that some apps show on black) is replaced by a 1200x630 JPEG.
        $ogImage = $settings['landing_og_image_path'] ?? null;
        if (! $ogImage || $ogImage === 'images/dlinic/Dlinic_Logo_Transparent.png') {
            $ogImage = 'images/dlinic/og-image.jpg';
        }
    @endphp
    <meta property="og:image" content="{{ asset($ogImage) }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset($settings['landing_favicon_path'] ?? 'images/dlinic/favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/dlinic/favicon-180x180.png') }}">

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            try {
                var saved = localStorage.getItem('dlinic_landing_theme');
                var fallback = '{{ $defaultTheme }}';
                var theme = (saved === 'dark' || saved === 'light') ? saved : fallback;
                if (theme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
            // Scroll Progress & Back-to-Top
            var progressBar = document.getElementById('lp-scroll-progress');
            var backTopBtn = document.getElementById('lp-back-top');
            window.addEventListener('scroll', function () {
                var scrollTop = window.scrollY || document.documentElement.scrollTop;
                var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                if (progressBar && docHeight > 0) {
                    progressBar.style.width = Math.min(100, (scrollTop / docHeight) * 100) + '%';
                }
                if (backTopBtn) {
                    var show = scrollTop > 420;
                    backTopBtn.classList.toggle('opacity-0', !show);
                    backTopBtn.classList.toggle('translate-y-4', !show);
                    backTopBtn.classList.toggle('pointer-events-none', !show);
                }
            }, { passive: true });
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/landing.js'])

    <style>
        :root {
            --lp-primary: {{ $settings['landing_color_primary'] ?? '#0875D1' }};
            --lp-primary-hover: {{ $settings['landing_color_primary_hover'] ?? '#0759A8' }};
            --lp-accent: {{ $settings['landing_color_accent'] ?? '#00A6B5' }};
            --lp-bg: {{ $settings['landing_color_bg_light'] ?? '#F8FBFD' }};
            --lp-surface-alt: #EEF5FC;
            --lp-card: {{ $settings['landing_color_card_light'] ?? '#FFFFFF' }};
            --lp-text: {{ $settings['landing_color_text_light'] ?? '#0B172A' }};
            --lp-muted: #52637A;
            --lp-border: #DCE6F2;
        }
        html.dark {
            --lp-bg: {{ $settings['landing_color_bg_dark'] ?? '#0B1120' }};
            --lp-surface-alt: #0F1A2E;
            --lp-card: {{ $settings['landing_color_card_dark'] ?? '#162238' }};
            --lp-text: {{ $settings['landing_color_text_dark'] ?? '#F1F5F9' }};
            --lp-muted: #94A3B8;
            --lp-border: #1E2D47;
        }
        body {
            background-color: var(--lp-bg);
            color: var(--lp-text);
            font-family: 'Cairo', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            transition: background-color 0.25s ease, color 0.25s ease;
        }
        .lp-surface-alt { background-color: var(--lp-surface-alt); }
        .lp-card { background-color: var(--lp-card); border: 1px solid var(--lp-border); }
        .lp-btn-primary {
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-hover));
            color: #ffffff;
        }
        .lp-btn-primary:hover { filter: brightness(1.06); }
        .lp-gradient-text {
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .lp-dot-grid {
            background-image: radial-gradient(color-mix(in srgb, var(--lp-primary) 16%, transparent) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .lp-text-primary { color: var(--lp-primary); }
        .lp-text-accent { color: var(--lp-accent); }
        .lp-text-muted { color: var(--lp-muted); }
        .lp-border { border-color: var(--lp-border); }

        .lp-ekg-path {
            stroke-dasharray: 260;
            stroke-dashoffset: 260;
            animation: lpEkgDraw 1.35s ease-in-out infinite;
        }
        @keyframes lpEkgDraw {
            0% { stroke-dashoffset: 260; opacity: 0.4; }
            50% { stroke-dashoffset: 0; opacity: 1; }
            100% { stroke-dashoffset: -260; opacity: 0.4; }
        }

        /* Floating & Shimmer Animations */
        @keyframes lpFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .lp-float { animation: lpFloat 5s ease-in-out infinite; }
        .lp-float-delay { animation: lpFloat 5.5s ease-in-out 1.2s infinite; }

        .lp-shimmer {
            position: relative;
            overflow: hidden;
        }
        .lp-shimmer::after {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transform: skewX(-20deg);
            animation: lpShimmer 3.8s ease-in-out infinite;
        }
        @keyframes lpShimmer {
            0%, 60% { left: -120%; }
            100% { left: 160%; }
        }

        /* Scroll Reveal Variants (Safe Progressive Enhancement) */
        [data-reveal] {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        [data-reveal="scale"] {
            transform: scale(0.95) translateY(14px);
        }
        [data-reveal="left"] {
            transform: translateX(-24px);
        }
        [data-reveal="right"] {
            transform: translateX(24px);
        }
        [data-reveal].is-visible {
            opacity: 1 !important;
            transform: translate(0, 0) scale(1) !important;
        }

        /* Ambient Orb Drift & Interactive Card Micro-Animations */
        @keyframes lpOrbDrift {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(18px, -14px) scale(1.06); }
        }
        .lp-orb { animation: lpOrbDrift 9s ease-in-out infinite; }
        .lp-orb-delay { animation: lpOrbDrift 11s ease-in-out 2s infinite reverse; }

        .lp-card-hover {
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease, border-color 0.3s ease;
        }
        .lp-card-hover:hover {
            transform: translateY(-6px);
        }
        .lp-icon-box {
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .lp-card-hover:hover .lp-icon-box {
            transform: scale(1.12) rotate(-5deg);
        }

        @keyframes lpPulseGlow {
            0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--lp-primary) 28%, transparent); }
            50% { box-shadow: 0 0 0 12px color-mix(in srgb, var(--lp-primary) 0%, transparent); }
        }
        .lp-pulse-glow { animation: lpPulseGlow 2.8s ease-in-out infinite; }

        @keyframes lpGradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .lp-gradient-animate {
            background-size: 200% 200%;
            animation: lpGradientFlow 7s ease infinite;
        }

        @keyframes lpDashFlow {
            to { stroke-dashoffset: -40; }
        }
        .lp-dash-flow {
            stroke-dasharray: 8 6;
            animation: lpDashFlow 1.8s linear infinite;
        }

        @keyframes lpTabCardIn {
            0% { opacity: 0; transform: translateY(18px) scale(0.97); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        .lp-tab-card-in {
            animation: lpTabCardIn 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes lpChatWiggle {
            0%, 100% { transform: rotate(0deg) scale(1); }
            15% { transform: rotate(-14deg) scale(1.1); }
            30% { transform: rotate(14deg) scale(1.12); }
            45% { transform: rotate(-12deg) scale(1.1); }
            60% { transform: rotate(10deg) scale(1.06); }
            75% { transform: rotate(-6deg) scale(1.03); }
        }
        .lp-chat-wiggle {
            animation: lpChatWiggle 0.85s ease-in-out 2;
        }

        @media (prefers-reduced-motion: reduce) {
            .lp-float, .lp-float-delay, .lp-shimmer::after, .lp-ekg-path, .lp-orb, .lp-orb-delay, .lp-pulse-glow, .lp-gradient-animate, .lp-dash-flow { animation: none !important; }
            [data-reveal] { opacity: 1 !important; transform: none !important; transition: none !important; }
        }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body class="antialiased selection:bg-sky-500/20"
      x-data="{
          dark: document.documentElement.classList.contains('dark'),
          mobileMenu: false,
          toggleTheme() {
              this.dark = !this.dark;
              document.documentElement.classList.toggle('dark', this.dark);
              try { localStorage.setItem('dlinic_landing_theme', this.dark ? 'dark' : 'light'); } catch (e) {}
          }
      }">

    {{-- Top Reading Progress Bar --}}
    <div id="lp-scroll-progress" class="fixed top-0 left-0 h-[3px] z-[60] transition-[width] duration-75"
         style="width: 0%; background: linear-gradient(90deg, var(--lp-primary), var(--lp-accent));"></div>

    @include('landing.partials._navbar')

    <main>
        @foreach($sections as $sectionKey => $sectionCfg)
            @continue(! $sectionCfg['visible'])
            @includeIf('landing.partials._' . $sectionKey)
        @endforeach
    </main>

    @include('landing.partials._footer')

    @include('landing.partials._chatbot')

    {{-- Floating Back-to-Top Button --}}
    <button id="lp-back-top" type="button"
            aria-label="{{ $isAr ? 'العودة للأعلى' : 'Back to top' }}"
            class="fixed bottom-6 {{ $isAr ? 'left-6' : 'right-6' }} z-40 w-11 h-11 rounded-2xl lp-btn-primary shadow-xl flex items-center justify-center opacity-0 translate-y-4 pointer-events-none transition-all duration-300 cursor-pointer">
        <span class="material-symbols-outlined text-[22px]">keyboard_arrow_up</span>
    </button>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            // Click handlers live here (not in data-on-click="") so the page can run under an enforced CSP.
            document.getElementById('lp-back-top')?.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
            document.querySelectorAll('[data-fill-subject]').forEach(function (link) {
                link.addEventListener('click', function () {
                    var subject = document.getElementById('lp-subject');
                    if (subject) subject.value = link.dataset.fillSubject;
                });
            });

            // A second tap while the message is being sent must not send it twice.
            document.querySelectorAll('form[data-single-submit]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (form.dataset.sending === '1') { event.preventDefault(); return; }
                    form.dataset.sending = '1';
                    form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                        button.disabled = true;
                        button.classList.add('opacity-60', 'cursor-wait');
                    });
                });
            });

            // Scroll Reveal Observer + Scroll Fallback (never leaves elements hidden)
            var revealEls = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));
            function revealVisible() {
                var vh = window.innerHeight || document.documentElement.clientHeight;
                revealEls.forEach(function (el) {
                    if (el.classList.contains('is-visible')) return;
                    var rect = el.getBoundingClientRect();
                    if (rect.top <= vh + 40) {
                        el.classList.add('is-visible');
                    }
                });
            }
            if ('IntersectionObserver' in window && revealEls.length) {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.01, rootMargin: '0px 0px 40px 0px' });
                revealEls.forEach(function (el) { observer.observe(el); });
                window.addEventListener('scroll', revealVisible, { passive: true });
                setTimeout(revealVisible, 120);
                setTimeout(function () {
                    revealEls.forEach(function (el) { el.classList.add('is-visible'); });
                }, 3500);
            } else {
                revealEls.forEach(function (el) { el.classList.add('is-visible'); });
            }

            // Stats Number Count-Up Observer
            var counters = document.querySelectorAll('[data-counter]');
            if ('IntersectionObserver' in window && counters.length) {
                var cObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;
                        var el = entry.target;
                        cObserver.unobserve(el);
                        var raw = (el.getAttribute('data-counter') || '').trim();
                        var match = raw.match(/^([^\d]*)(\d+(?:\.\d+)?)(.*)$/);
                        if (!match || raw.indexOf('/') !== -1) return;
                        var prefix = match[1], target = parseFloat(match[2]), suffix = match[3];
                        var isFloat = match[2].indexOf('.') !== -1;
                        var duration = 1100, start = performance.now();
                        function step(now) {
                            var p = Math.min((now - start) / duration, 1);
                            var eased = 1 - Math.pow(1 - p, 3);
                            var val = target * eased;
                            el.textContent = prefix + (isFloat ? val.toFixed(1) : Math.round(val)) + suffix;
                            if (p < 1) requestAnimationFrame(step);
                            else el.textContent = raw;
                        }
                        requestAnimationFrame(step);
                    });
                }, { threshold: 0.3 });
                counters.forEach(function (el) { cObserver.observe(el); });
            }
            // Scroll Progress & Back-to-Top
            var progressBar = document.getElementById('lp-scroll-progress');
            var backTopBtn = document.getElementById('lp-back-top');
            window.addEventListener('scroll', function () {
                var scrollTop = window.scrollY || document.documentElement.scrollTop;
                var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                if (progressBar && docHeight > 0) {
                    progressBar.style.width = Math.min(100, (scrollTop / docHeight) * 100) + '%';
                }
                if (backTopBtn) {
                    var show = scrollTop > 420;
                    backTopBtn.classList.toggle('opacity-0', !show);
                    backTopBtn.classList.toggle('translate-y-4', !show);
                    backTopBtn.classList.toggle('pointer-events-none', !show);
                }
            }, { passive: true });
        })();
    </script>
</body>
</html>
