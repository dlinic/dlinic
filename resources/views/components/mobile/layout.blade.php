@props([
    'title' => null,
    'activeTab' => 'home',
    'hideBottomNav' => false,
])
@php
    $pageTitle = $title ?: __('mobile.common.app_title');
    $initialTheme = request()->cookie('myclinic_theme_mode') ?? session('theme_mode') ?? 'light';
    $initialTheme = in_array($initialTheme, ['light', 'dark'], true) ? $initialTheme : 'light';
@endphp
    <!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getCurrentLocaleDirection() ?? (app()->getLocale() === 'ar' ? 'rtl' : 'ltr') }}" @class(['dark' => $initialTheme === 'dark'])>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        // Which app session (patient/staff) the server considers signed in, so the app can
        // notice when it lost its API token and not show a "signed in" screen that can't act.
        $mobileSessionGuard = request()->hasSession()
            ? request()->session()->get(\App\Services\Mobile\MobileBrowserSession::GUARD_KEY)
            : null;
    @endphp
    @if (in_array($mobileSessionGuard, ['patient', 'staff'], true))
        <meta name="mobile-session-guard" content="{{ $mobileSessionGuard }}">
    @endif
    @php
        // Who is signed in, so data kept on the phone for offline use belongs to this account
        // only and is wiped when they sign out (see offlineStore.js).
        // The clinic is part of it: with a database per clinic, patient #1 of two clinics is not the same person,
        // and switching clinic must not show the previous clinic's saved copy.
        $offlineIdentity = auth('staff')->check() ? 'staff:'.auth('staff')->user()->clinic_id.':'.auth('staff')->id()
            : (auth('patient')->check() ? 'patient:'.auth('patient')->user()->clinic_id.':'.auth('patient')->id() : 'guest');
    @endphp
    <meta name="dlinic-identity" content="{{ $offlineIdentity }}">
    @php
        $userAgent = request()->header('User-Agent') ?? '';
        $isMobileDevice = preg_match('/(Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|wv|Mobile|NativePHP)/i', $userAgent)
            || request()->header('X-Native-App') === '1'
            || request()->header('X-NativePHP') === '1'
            || request()->header('X-NativePHP-Req-Id') !== null
            || request()->cookie('is_native_app') === '1'
            || request()->has('native');

        if (request()->has('simulator')) {
            $simulatorParam = request('simulator');
            $isSimulatorActive = ($simulatorParam === '1' || $simulatorParam === 'true' || $simulatorParam === '');
            cookie()->queue('mobile_simulator_active', $isSimulatorActive ? '1' : '0', 60 * 24 * 7);
            session(['mobile_simulator_active' => $isSimulatorActive]);
        } else {
            $isSimulatorActive = session('mobile_simulator_active', request()->cookie('mobile_simulator_active') === '1');
        }

        $showSimulator = !$isMobileDevice && $isSimulatorActive;

        $appMode = config('clinicapps.app_mode', 'aggregator');
        $isPreauthFlow = request()->routeIs('mobile.login*', 'mobile.register*', 'mobile.workspaces*', 'mobile.choose-doctor*', 'mobile.scan-qr*')
            || request()->is('mobile/login*', 'mobile/register*', 'mobile/workspaces*', 'mobile/choose-doctor*', 'mobile/scan-qr*');
        // A clinic's own (white-label) app is always branded as that clinic.
        $whiteLabelAppContext = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->forRequest(request());
        if ($whiteLabelAppContext) {
            $resolvedClinicId = $whiteLabelAppContext['clinic_id'];
        } elseif ($isPreauthFlow && !request('clinic_id')) {
            $resolvedClinicId = null;
        } else {
            $resolvedClinicId = request('clinic_id')
                ?? request('doctor_id')
                ?? session('active_clinic_id')
                ?? request()->cookie('active_clinic_id')
                ?? (auth()->guard('patient')->check() ? auth()->guard('patient')->user()?->clinic_id : null);
        }

        // Only auto-resolve fallback clinic if the app is deployed in dedicated White-Label mode
        if (! $resolvedClinicId && $appMode === 'white_label') {
            try {
                if (\App\Support\SchemaCache::hasTable('clinics', (new \App\Models\Clinic)->getConnectionName())) {
                    $resolvedClinicId = \App\Models\Clinic::where('app_type', 'white_label')->where('status', 'active')->first()?->id
                        ?? \App\Models\Clinic::where('status', 'active')->first()?->id
                        ?? \App\Models\Clinic::first()?->id;

                    if (! $resolvedClinicId && \App\Models\Clinic::count() === 0) {
                        $defaultClinic = \App\Models\Clinic::firstOrCreate(
                            ['slug' => 'dlinic-default'],
                            [
                                'name' => __('mobile.common.default_unified_clinic'),
                                'status' => 'active',
                                'app_type' => 'white_label',
                                'workspace_qr_token' => \Illuminate\Support\Str::random(32),
                                'workspace_short_code' => 'DLINIC-01',
                            ]
                        );
                        $resolvedClinicId = $defaultClinic->id;
                    }
                }
            } catch (\Throwable $e) {}
        }

        $activeClinicForBranding = null;
        if (\App\Support\SchemaCache::hasTable('clinics', (new \App\Models\Clinic)->getConnectionName())) {
            try {
                if ($resolvedClinicId) {
                    $activeClinicForBranding = \App\Models\Clinic::find($resolvedClinicId);
                }
                if (! $activeClinicForBranding && request()->is('mobile/doctor-admin*')) {
                    $activeClinicForBranding = app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveClinic();
                }
            } catch (\Throwable $e) {}
        }
    @endphp
    @if($resolvedClinicId)
        <meta name="clinic-id" content="{{ $resolvedClinicId }}">
    @endif
    @php
        $appConfigForMeta = $activeClinicForBranding?->app;
        // Prefer the version the installed app reports; the server cannot know which build is installed.
        $nativeShellIdentity = \App\Support\NativeShellIdentity::fromRequest(request());
        $appVersionMeta = $nativeShellIdentity?->version ?? $appConfigForMeta?->version ?? config('app.version', '1.0.0');
        $appBuildMeta = $nativeShellIdentity?->build ?? $appConfigForMeta?->build_number ?? 1;
    @endphp
    <meta name="app-version" content="{{ $appVersionMeta }}">
    <meta name="app-build-id" content="{{ $appBuildMeta }}">
    <meta name="theme-color" content="#020617">
    <meta name="color-scheme" content="light dark">
    <meta name="view-transition" content="same-origin">
    <title>{{ $pageTitle }}</title>

    @if($activeClinicForBranding && !empty($activeClinicForBranding->primary_color))
        @php
            $brandHex = $activeClinicForBranding->primary_color;
            $cleanHex = ltrim($brandHex, '#');
            if (strlen($cleanHex) === 3) {
                $cleanHex = $cleanHex[0].$cleanHex[0].$cleanHex[1].$cleanHex[1].$cleanHex[2].$cleanHex[2];
            }
            $r = hexdec(substr($cleanHex, 0, 2));
            $g = hexdec(substr($cleanHex, 2, 2));
            $b = hexdec(substr($cleanHex, 4, 2));
        @endphp
        <style id="clinic-server-branding">
            /* Beats app.css's `html.dark` defaults, or dark mode turns every clinic blue. */
            html:root, html.dark:root {
                --clinic-primary: {{ $brandHex }};
                --clinic-primary-hover: {{ $brandHex }};
                --clinic-primary-soft: rgba({{ $r }}, {{ $g }}, {{ $b }}, 0.15);
                --clinic-primary-ghost: rgba({{ $r }}, {{ $g }}, {{ $b }}, 0.06);
                --clinic-primary-light: rgba({{ $r }}, {{ $g }}, {{ $b }}, 0.10);
                --clinic-primary-ring: rgba({{ $r }}, {{ $g }}, {{ $b }}, 0.25);
            }
        </style>
    @endif

    <!-- 🌐 Global Mobile i18n & Localization Context -->
    <script nonce="{{ $cspNonce ?? '' }}">
        window.__locale = '{{ app()->getLocale() }}';
        window.__dir = '{{ \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getCurrentLocaleDirection() ?? (app()->getLocale() === 'ar' ? 'rtl' : 'ltr') }}';
        window.__multiLanguageEnabled = {{ app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled() ? 'true' : 'false' }};
        window.__appMode = '{{ $appMode }}';
    </script>
    {{-- Translations load once as a cached script instead of ~400 KB inside every page. --}}
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ \App\Http\Controllers\Mobile\MobileTranslationsController::url(app()->getLocale()) }}"></script>

    <!-- 🚀 Critical Inline Theme Controller to Ensure Flawless Zero-Lag Operation -->
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            function updateThemeIcons() {
                var isDark = document.documentElement.classList.contains('dark');
                var iconName = isDark ? 'light_mode' : 'dark_mode';
                document.querySelectorAll('#theme-icon, [data-theme-icon]').forEach(function (icon) {
                    icon.textContent = iconName;
                });
            }

            function applyThemeMode() {
                try {
                    var savedMode = localStorage.getItem('myclinic_theme_mode');
                    // Default to light (matches the preferences screen) and only
                    // switch to dark when the user explicitly saved dark mode.
                    if (savedMode === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else if (savedMode === 'light') {
                        document.documentElement.classList.remove('dark');
                    }
                    updateThemeIcons();
                } catch (e) {}
            }
            applyThemeMode();
            window.addEventListener('pageshow', applyThemeMode);

            // Status bar icons (clock, battery) follow the app theme the moment it changes, from any
            // theme button: dark icons on a light page, light icons on a dark page. Several buttons
            // only toggle the "dark" class, so watch the class instead of each button.
            (function watchThemeForStatusBar() {
                var root = document.documentElement;
                var lastDark = null;
                function sync() {
                    var dark = root.classList.contains('dark');
                    if (dark === lastDark) return;
                    lastDark = dark;
                    try {
                        if (window.DlinicStatusBar && typeof window.DlinicStatusBar.postMessage === 'function') {
                            window.DlinicStatusBar.postMessage(JSON.stringify({ type: 'statusBar', style: dark ? 'light' : 'dark' }));
                            root.classList.add('native-status-bar');
                        } else if (window.AndroidBridge && typeof window.AndroidBridge.setStatusBarStyle === 'function') {
                            window.AndroidBridge.setStatusBarStyle(dark ? 'light' : 'dark');
                        }
                    } catch (e) {}
                    var meta = document.querySelector('meta[name="theme-color"]');
                    if (meta) meta.setAttribute('content', dark ? '#020617' : '#FFFFFF');
                }
                if (window.MutationObserver) {
                    new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['class'] });
                }
                sync();
            })();

            window.toggleThemeMode = window.toggleThemeMode || function () {
                document.documentElement.classList.add('theme-transitioning');
                var isDark = document.documentElement.classList.toggle('dark');
                var newMode = isDark ? 'dark' : 'light';
                try {
                    localStorage.setItem('myclinic_theme_mode', newMode);
                } catch (e) {}
                setTimeout(function () {
                    document.documentElement.classList.remove('theme-transitioning');
                }, 350);
                updateThemeIcons();
                return newMode;
            };

            window.updateThemeIcons = updateThemeIcons;

            if (!window.__themeListenerAttached) {
                window.__themeListenerAttached = true;
                document.addEventListener('click', function (e) {
                    var trigger = e.target.closest('#theme-toggle-btn, [data-theme-toggle]');
                    if (trigger) {
                        if (e.__themeHandled) return;
                        e.__themeHandled = true;
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        if (typeof window.toggleThemeMode === 'function') {
                            window.toggleThemeMode();
                        }
                        if (typeof window.updateThemeIcons === 'function') {
                            window.updateThemeIcons();
                        }
                    }
                }, true);
            }

            if (!window.__inlineLogoutAttached) {
                window.__inlineLogoutAttached = true;
                document.addEventListener('click', function (e) {
                    var trigger = e.target.closest('#logout-btn, [data-mobile-logout]');
                    if (trigger) {
                        try {
                            localStorage.removeItem('myclinic_auth_token');
                            localStorage.removeItem('myclinic_auth_user');
                            localStorage.removeItem('myclinic_auth_guard');
                        } catch (err) {}
                    }
                }, true);
            }

            // Seamless Soft Keyboard Observer (Zero Delay & Instant Restoration)
            (function setupKeyboardDetector() {
                var baseHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;

                function updateKeyboardState() {
                    if (!document.body) return;
                    // Newer APKs keep the page full size and report the keyboard themselves.
                    if (document.documentElement.classList.contains('native-kb')) return;
                    var currentH = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                    if (currentH > baseHeight) {
                        baseHeight = currentH;
                    }
                    var isKeyboardVisible = (baseHeight - currentH) > 140;

                    if (isKeyboardVisible) {
                        document.body.setAttribute('data-keyboard-open', 'true');
                    } else {
                        document.body.removeAttribute('data-keyboard-open');
                    }
                }

                if (window.visualViewport) {
                    window.visualViewport.addEventListener('resize', updateKeyboardState);
                } else {
                    window.addEventListener('resize', updateKeyboardState);
                }

                document.addEventListener('focusout', function() {
                    requestAnimationFrame(updateKeyboardState);
                }, true);
            })();

            // Keyboard from the Android app (APKs built after 2026-12-10). The app keeps the page full size and
            // calls this once with the keyboard's final height (CSS px) when it starts to open
            // or close. The page then shrinks its own shell above the keyboard at once (CSS below),
            // so bottom sheets and the focused field sit on top of the keyboard.
            // Older APKs never call it, so nothing here changes for them.
            (function setupNativeKeyboard() {
                var root = document.documentElement;
                var revealTimer = null;

                function isTypingField(el) {
                    if (!el || el === document.body) return false;
                    if (el.isContentEditable) return true;
                    var tag = el.tagName;
                    if (tag === 'TEXTAREA') return true;
                    if (tag !== 'INPUT') return false;
                    return !/^(button|submit|reset|checkbox|radio|file|range|color|hidden|image)$/i.test(el.type || '');
                }

                function scrollAreaOf(el) {
                    for (var n = el.parentElement; n && n !== document.body; n = n.parentElement) {
                        var oy = getComputedStyle(n).overflowY;
                        if ((oy === 'auto' || oy === 'scroll') && n.scrollHeight > n.clientHeight) return n;
                    }
                    return null;
                }

                // The whole page must never scroll: only the content area inside it does. Otherwise the
                // header slides off the top and an empty gap is left above the keyboard.
                function pinPage() {
                    if (window.scrollY || document.documentElement.scrollTop || document.body.scrollTop) {
                        window.scrollTo(0, 0);
                        document.documentElement.scrollTop = 0;
                        document.body.scrollTop = 0;
                    }
                }

                function revealFocusedField(instant) {
                    var h = parseFloat(root.style.getPropertyValue('--kb')) || 0;
                    var el = document.activeElement;
                    pinPage();
                    if (h <= 0 || !isTypingField(el)) return;
                    var area = scrollAreaOf(el);
                    if (!area) return;
                    var areaRect = area.getBoundingClientRect();
                    var top = Math.max(0, areaRect.top) + 8;
                    var bottom = Math.min(window.innerHeight - h, areaRect.bottom) - 12;
                    // A sticky button bar at the bottom of the area covers part of it.
                    var bars = area.querySelectorAll('[data-sticky-bottom-action="true"], .sticky.bottom-0');
                    for (var i = 0; i < bars.length; i++) {
                        var b = bars[i].getBoundingClientRect();
                        if (b.height > 0 && b.top < bottom && b.top > top) bottom = b.top - 8;
                    }
                    var rect = el.getBoundingClientRect();
                    var delta = 0;
                    if (rect.bottom > bottom) delta = rect.bottom - bottom;
                    else if (rect.top < top) delta = rect.top - top;
                    // Instant when the keyboard opens: the slide animation above already covers it.
                    if (delta) area.scrollBy({ top: delta, behavior: instant === true ? 'auto' : 'smooth' });
                }

                window.addEventListener('scroll', function () {
                    if (root.classList.contains('native-kb')) pinPage();
                }, { passive: true });

                // Blocks that move when the shell shrinks or grows: the page content, button bars,
                // the tab bar and open bottom sheets.
                function movingBlocks() {
                    var list = [];
                    var main = document.getElementById('mobile-main-viewport');
                    if (main) list = list.concat(Array.prototype.slice.call(main.children));
                    var more = document.querySelectorAll('[data-sticky-bottom-action="true"], .sticky.bottom-0, #mobile-footer-container, #phone-simulator-shell .absolute.inset-0 > *, .fixed.inset-0 > *');
                    for (var i = 0; i < more.length; i++) if (list.indexOf(more[i]) === -1) list.push(more[i]);
                    return list.filter(function (el) { return el.getClientRects().length > 0; });
                }

                var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function applyKeyboard(h) {
                    // The shell has to reach its new size at once: if the field is still under the
                    // keyboard when the browser checks, the browser shifts its whole view and leaves an
                    // empty gap. To keep it smooth anyway, each block is drawn back where it was and then
                    // glides to its new place while the keyboard slides (FLIP).
                    var blocks = reduceMotion ? [] : movingBlocks();
                    var before = blocks.map(function (el) { return el.getBoundingClientRect().top; });
                    // The focused field's own containers too: a chat box sits at the bottom of a
                    // container whose top never moves, so none of the blocks above would show it moving.
                    var chain = [];
                    var shell = document.getElementById('phone-simulator-shell');
                    if (!reduceMotion && isTypingField(document.activeElement)) {
                        for (var a = document.activeElement; a && a !== shell && a !== document.body; a = a.parentElement) chain.push(a);
                    }
                    var chainBefore = chain.map(function (el) { return el.getBoundingClientRect().top; });
                    blocks.forEach(function (el) { el.style.transition = 'none'; el.style.transform = ''; });

                    root.classList.add('native-kb');
                    root.style.setProperty('--kb', h + 'px');
                    if (document.body) {
                        if (h > 0) {
                            document.body.setAttribute('data-keyboard-open', 'true');
                        } else {
                            document.body.removeAttribute('data-keyboard-open');
                        }
                    }
                    clearTimeout(revealTimer);
                    if (h > 0) revealFocusedField(true);

                    var shifts = [];
                    blocks.forEach(function (el, i) {
                        var r = el.getBoundingClientRect();
                        var d = 0;
                        if (r.height > 0 && el.getClientRects().length > 0) {
                            d = before[i] - r.top;
                            // A block inside another moving block already rides along with it.
                            for (var j = 0; j < i; j++) {
                                if (shifts[j] && blocks[j].contains(el)) d -= shifts[j];
                            }
                        }
                        shifts.push(Math.abs(d) >= 2 ? d : 0);
                    });
                    if (chain.length) {
                        // The outermost container that moved together with the field.
                        var fieldMove = chainBefore[0] - chain[0].getBoundingClientRect().top;
                        var mover = null, moverBefore = 0;
                        for (var c = 0; c < chain.length; c++) {
                            var mv = chainBefore[c] - chain[c].getBoundingClientRect().top;
                            if (Math.abs(mv - fieldMove) > 2) break;
                            mover = chain[c]; moverBefore = chainBefore[c];
                        }
                        if (mover && Math.abs(fieldMove) >= 2 && blocks.indexOf(mover) === -1) {
                            var md = moverBefore - mover.getBoundingClientRect().top;
                            for (var k = 0; k < blocks.length; k++) {
                                if (shifts[k] && blocks[k].contains(mover)) md -= shifts[k];
                            }
                            var coveredByChild = blocks.some(function (b, k) { return shifts[k] && mover.contains(b); });
                            if (Math.abs(md) >= 2 && !coveredByChild) {
                                mover.style.transition = 'none';
                                blocks.push(mover);
                                shifts.push(md);
                            }
                        }
                    }
                    blocks.forEach(function (el, i) {
                        if (shifts[i]) el.style.transform = 'translateY(' + shifts[i] + 'px)';
                    });
                    if (!shifts.some(Boolean)) return;
                    requestAnimationFrame(function () {
                        blocks.forEach(function (el, i) {
                            if (!shifts[i]) return;
                            el.style.transition = 'transform 260ms cubic-bezier(.2,.8,.2,1)';
                            el.style.transform = '';
                        });
                        setTimeout(function () {
                            blocks.forEach(function (el) { if (!el.style.transform) el.style.transition = ''; });
                        }, 320);
                    });
                }

                // How much of the page the keyboard really covers. Phones differ:
                //  - most keep the page full size and only shrink the visible area (visualViewport);
                //  - some (seen on an OPPO, Android 13) also shrink the whole page themselves.
                // On the second kind, shrinking by the app's keyboard height again would push the
                // page far above the keyboard, so take off what the phone already shrank.
                var nativeKb = 0;
                var fullHeight = window.innerHeight;
                var fullWidth = window.innerWidth;

                function keyboardCover() {
                    var vv = window.visualViewport;
                    var gap = vv ? Math.max(0, Math.round(window.innerHeight - vv.height)) : 0;
                    if (gap > 140) return gap;
                    if (nativeKb <= 0) return 0;
                    var alreadyShrunk = Math.max(0, fullHeight - window.innerHeight);
                    var rest = nativeKb - alreadyShrunk;
                    return rest > 40 ? Math.round(rest) : 0;
                }

                function syncKeyboard() {
                    var cover = keyboardCover();
                    var current = parseFloat(root.style.getPropertyValue('--kb')) || 0;
                    if (root.classList.contains('native-kb') && Math.abs(current - cover) < 2) return;
                    if (cover === 0 && !root.classList.contains('native-kb')) return;
                    applyKeyboard(cover);
                }

                window.__dlinicKeyboard = function (height) {
                    nativeKb = Math.max(0, Math.round(Number(height) || 0));
                    root.classList.add('native-kb');
                    syncKeyboard();
                };

                if (window.visualViewport) {
                    var lastVisible = window.visualViewport.height;
                    window.visualViewport.addEventListener('resize', function () {
                        var h = window.visualViewport.height;
                        // The visible area grew a lot: the keyboard is going away. Don't wait for
                        // the app's own "0" a few frames later.
                        if (h - lastVisible > 140) nativeKb = 0;
                        lastVisible = h;
                        syncKeyboard();
                    });
                }
                window.addEventListener('resize', function () {
                    var vv = window.visualViewport;
                    var open = nativeKb > 0 || (vv && window.innerHeight - vv.height > 140);
                    // Remember the full page height (no keyboard). On the OPPO the page shrinks a moment
                    // before the app reports the keyboard, so a big drop is never taken as the new full
                    // height; only a rotation or a small change (system bars) resets it.
                    if (window.innerWidth !== fullWidth) {
                        fullWidth = window.innerWidth;
                        fullHeight = window.innerHeight;
                    } else if (window.innerHeight > fullHeight || (!open && fullHeight - window.innerHeight < 140)) {
                        fullHeight = window.innerHeight;
                    }
                    if (root.classList.contains('native-kb')) syncKeyboard();
                });

                // A field focused while the keyboard is already up (e.g. Next) may sit under it.
                document.addEventListener('focusin', function () {
                    if (!root.classList.contains('native-kb')) return;
                    clearTimeout(revealTimer);
                    revealTimer = setTimeout(revealFocusedField, 60);
                }, true);
            })();

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', updateThemeIcons);
            } else {
                updateThemeIcons();
            }
            window.addEventListener('mobile:navigated', updateThemeIcons);
        })();
    </script>
    <style>
        html.dark, html.dark body {
            background-color: #020617;
            color-scheme: dark;
        }

        /* Universal Focus & Tap Highlight Reset (Removes black focus border outline across the entire app) */
        *, *::before, *::after {
            -webkit-tap-highlight-color: transparent !important;
        }
        *:focus,
        *:focus-visible,
        button:focus,
        button:focus-visible,
        input:focus,
        input:focus-visible,
        a:focus,
        a:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }
        input:focus, textarea:focus, select:focus {
            outline: none !important;
        }

        /* Twemoji Messenger-Style High-Res Graphics */
        img.emoji {
            height: 1.25em;
            width: 1.25em;
            margin: 0 0.05em 0 0.1em;
            vertical-align: -0.1em;
            display: inline-block;
        }

        @view-transition {
            navigation: auto;
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 0.15s;
            animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }

        @media (max-width: 639px) {
            html, body {
                height: 100% !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
            }
            #phone-simulator-shell {
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
        }

        /* Bottom Safe-Area Insets for Android Gesture Line & 3-Button Navigation Bar */
        #mobile-footer-container,
        .pb-safe-nav {
            padding-bottom: 32px;
            padding-bottom: max(env(safe-area-inset-bottom, 32px), 32px);
        }
        .pb-safe-action {
            padding-bottom: calc(0.75rem + 32px) !important;
            padding-bottom: calc(0.75rem + max(env(safe-area-inset-bottom, 32px), 32px)) !important;
        }
        @if ($showSimulator ?? false)
        @media (min-width: 640px) {
            #phone-simulator-shell {
                transform: translateZ(0);
                contain: paint;
            }
            #mobile-footer-container,
            .pb-safe-nav {
                padding-bottom: 0px !important;
            }
            .pb-safe-action {
                padding-bottom: 1rem !important;
            }
        }
        @endif

        /* Seamless Virtual Keyboard Handling: Prevent squishing scrollable forms */
        html:not(.native-kb) body[data-keyboard-open="true"] [data-sticky-bottom-action="true"],
        html:not(.native-kb) body[data-keyboard-open="true"] .sticky.bottom-0 {
            display: none !important;
        }

        /* Keyboard from the Android app (APKs built after 2026-12-10, see window.__dlinicKeyboard): the page
           stays full size, so shrink the app shell above the keyboard ourselves. Overlays
           inside the shell (bottom sheets) follow it; full-screen fixed overlays stop at the
           keyboard's top edge. Older APKs never set .native-kb. */
        html.native-kb {
            overflow: hidden !important;
            height: 100vh !important;
        }
        html.native-kb body {
            min-height: 0 !important;
            height: 100vh !important;
            overflow: hidden !important;
        }
        html.native-kb #phone-simulator-shell {
            flex: none !important;
            min-height: 0 !important;
            height: calc(100vh - var(--kb, 0px)) !important;
        }
        html.native-kb .fixed.inset-0 {
            bottom: var(--kb, 0px);
        }
        /* While typing, the tab bar steps aside (like WhatsApp) and bars sitting on the keyboard
           drop the gap kept for the phone's gesture line. A page's own footer (buttons) stays. */
        html.native-kb body[data-keyboard-open="true"] #mobile-footer-container:not([data-custom-footer]) {
            display: none !important;
        }
        html.native-kb body[data-keyboard-open="true"] #mobile-footer-container,
        html.native-kb body[data-keyboard-open="true"] .pb-safe-nav {
            padding-bottom: 0 !important;
        }
        html.native-kb body[data-keyboard-open="true"] .pb-safe-action {
            padding-bottom: 0.75rem !important;
        }
    </style>

    {{-- Cairo ships with the app's own files (resources/fonts, declared in app.css): ask for the
         Arabic part right away so text appears in its final font from the first paint, also offline. --}}
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/cairo-arabic.woff2') }}" crossorigin>
    {{-- The icon font ships with the app's own files (resources/fonts) and stays on the phone
         after the first download: show icons only once it is ready (never their names). --}}
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var root = document.documentElement;
            var ready = function () { root.classList.add('icons-ready'); };
            if (!document.fonts || !document.fonts.forEach) { ready(); return; }
            // The font is declared in the app's CSS, which may not be parsed yet: look for it
            // until it shows up, ask for it, and mark the page once it has loaded.
            var tries = 0;
            (function check() {
                var face = null;
                try {
                    document.fonts.forEach(function (f) {
                        if (!face && String(f.family).indexOf('Material Symbols Outlined') !== -1) { face = f; }
                    });
                } catch (e) { ready(); return; }
                if (face && face.status === 'loaded') { ready(); return; }
                if (face && face.status === 'unloaded') { try { face.load(); } catch (e) {} }
                if (++tries < 300) { setTimeout(check, 100); }
            })();
        })();
    </script>

    <!-- Vite Assets (Tailwind CSS + Dedicated Mobile Vanilla JS Bundle) -->
    @vite(['resources/css/app.css', 'resources/js/mobile/app.js'])
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
@if ($showSimulator)
<body class="bg-[#EDF4FA] dark:bg-slate-950 h-screen sm:min-h-screen py-0 sm:py-4 antialiased text-clinic-text select-none flex flex-col sm:flex-row sm:items-start sm:justify-center overflow-hidden sm:overflow-auto">

<!-- 🌟 Master Workspace Container: Side Navigator + Phone Simulator -->
<div class="flex sm:items-start sm:justify-center gap-6 w-full max-w-7xl mx-auto px-0 sm:px-4 h-full sm:h-auto my-auto sm:my-4">

    <!-- 1. Desktop Sidebar Navigation (Beside Simulator on Blue Background) -->
    <x-mobile.desktop-screens-sidebar/>

    <!-- 2. Mobile Device Simulator Wrapper (External Controls + Phone Shell) -->
    <div class="flex flex-col items-center gap-3 flex-shrink-0 w-full sm:w-[412px] z-10">

        <!-- 🌟 External Simulator Specialty Switcher Bar (فوق المحاكي بره الأبلكيشن) -->
        @if (request()->is('mobile/doctor-admin*') || request()->has('specialty'))
            @php
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $currentSpecialtySlug = $hubService->getClinicSpecialtySlug();
                $specialtiesList = [
                    ['slug' => 'general', 'label' => __('mobile.system.spec_general'), 'icon' => 'stethoscope'],
                    ['slug' => 'internal', 'label' => __('mobile.system.spec_internal'), 'icon' => 'vital_signs'],
                    ['slug' => 'gynecology', 'label' => __('mobile.system.spec_gynecology'), 'icon' => 'pregnant_woman'],
                    ['slug' => 'dentistry', 'label' => __('mobile.system.spec_dentistry'), 'icon' => 'dentistry'],
                    ['slug' => 'pediatrics', 'label' => __('mobile.system.spec_pediatrics'), 'icon' => 'child_care'],
                    ['slug' => 'ophthalmology', 'label' => __('mobile.system.spec_ophthalmology'), 'icon' => 'visibility'],
                    ['slug' => 'dermatology', 'label' => __('mobile.system.spec_dermatology'), 'icon' => 'dermatology'],
                    ['slug' => 'psychiatry', 'label' => __('mobile.system.spec_psychiatry'), 'icon' => 'psychology'],
                ];
            @endphp
            <div id="simulator-specialty-bar" class="hidden sm:flex flex-col w-full bg-white/95 dark:bg-slate-900/95 backdrop-blur-md rounded-2xl p-2.5 shadow-sm border border-slate-200/90 dark:border-slate-800 text-start select-none gap-1.5 flex-shrink-0">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-[11px] font-black text-slate-800 dark:text-slate-100">{{ __('mobile.system.sim_preview_label') }}</span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 font-mono">Multi-Specialty Engine</span>
                </div>
                <div class="flex items-center gap-1 overflow-x-auto hide-scrollbar py-0.5">
                    @foreach ($specialtiesList as $spec)
                        @php
                            $isActive = $currentSpecialtySlug === $spec['slug'];
                        @endphp
                        <a href="{{ request()->fullUrlWithQuery(['specialty' => $spec['slug']]) }}"
                           title="{{ $spec['label'] }}"
                           class="px-2.5 py-1 rounded-xl text-[11px] font-black whitespace-nowrap transition-all flex items-center gap-1 {{ $isActive ? 'bg-clinic-primary text-white shadow-xs ring-2 ring-clinic-primary/25' : 'bg-slate-100 hover:bg-slate-200/90 text-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                            <span class="material-symbols-outlined text-[13px]">{{ $spec['icon'] }}</span>
                            <span>{{ $spec['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Mobile Device Simulator Shell -->
        <div id="phone-simulator-shell"
             class="fixed inset-0 sm:relative sm:inset-auto w-full sm:w-[412px] h-full sm:h-[880px] bg-clinic-bg sm:rounded-[48px] sm:shadow-[0_25px_70px_rgba(0,0,0,0.5)] sm:border-[10px] sm:border-slate-800 flex flex-col overflow-hidden flex-shrink-0 z-10">

        <!-- Simulator Status Bar & Dynamic Island (Desktop Preview Mode) -->
        <header
            class="hidden sm:flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 select-none flex-shrink-0 z-50 relative">
            <!-- In-app Subtle Navigation Progress Bar -->
            <div id="simulator-progress-bar"
                 class="absolute bottom-0 left-0 right-0 h-0.5 bg-clinic-primary transform scale-x-0 transition-transform duration-200 origin-left"></div>

            <!-- Simulated Clock -->
            <span class="text-xs font-bold text-clinic-text font-mono" id="sim-clock">09:41</span>
            <!-- Camera Notch -->
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <!-- Status Icons -->
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </header>

        <!-- Main Scrollable Viewport -->
        <main id="mobile-main-viewport" class="flex-1 w-full overflow-y-auto hide-scrollbar relative">
            <x-mobile.trial-banner-and-modal :clinic="$activeClinicForBranding" />
            {{ $slot }}
        </main>

        <!-- Bottom Navigation Bar or Custom Page Footer -->
        <div id="mobile-footer-container" @if (isset($footer)) data-custom-footer="true" @endif class="w-full z-40 flex-shrink-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/60 shadow-[0_-3px_12px_rgba(0,0,0,0.03)] pb-safe-nav {{ (!isset($footer) && ($hideBottomNav ?? false)) ? 'hidden' : '' }}">
            @if (isset($footer))
                {{ $footer }}
                <!-- Mobile Home Indicator -->
                <div class="hidden sm:flex justify-center pb-2 bg-clinic-card">
                    <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                </div>
            @elseif (!isset($hideBottomNav) || !$hideBottomNav)
                @if (request()->is('mobile/doctor-admin*'))
                    <x-mobile.doctor-bottom-nav :active="$activeTab ?? 'dashboard'"/>
                @else
                    <x-mobile.bottom-nav :active="$activeTab ?? 'home'" :clinic="$activeClinicForBranding"/>
                @endif
                <!-- Mobile Home Indicator -->
                <div class="hidden sm:flex justify-center pb-2 bg-clinic-card">
                    <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                </div>
            @endif
        </div>

        <!-- Global Sliding Side Drawer (Only on authenticated app pages) -->
        <div id="mobile-drawer-container">
            @if (!isset($hideBottomNav) || !$hideBottomNav)
                <x-mobile.side-drawer :activeTab="$activeTab ?? 'home'" :clinic="$activeClinicForBranding"/>
            @endif
        </div>

        <!-- Page Modals Slot (Contained strictly inside phone frame) -->
        <div id="mobile-modals-container">
            {{ $modals ?? '' }}
        </div>

        <!-- In-App Toast & Alerts Floating Container -->
        <div id="toast-container" class="absolute top-14 left-3 right-3 z-[110] pointer-events-none flex flex-col gap-2 items-center"></div>

        <!-- 💓 Medical Heartbeat Pulse Page Transition Loader -->
        <x-mobile.pulse-loader />

    </div>
    <!-- End 2. Mobile Device Simulator Wrapper -->
    </div>

</div>
@else
{{-- 📱 Real Native / Mobile Full-Screen Layout (100% full screen, zero desktop frames, zero sidebars) --}}
<body class="bg-clinic-bg dark:bg-slate-950 min-h-screen h-full w-full antialiased text-clinic-text select-none overflow-x-hidden flex flex-col m-0 p-0">

    <div id="phone-simulator-shell" class="w-full h-full min-h-screen bg-clinic-bg flex flex-col flex-1 relative overflow-hidden m-0 p-0">

        <!-- Main Scrollable Viewport -->
        <main id="mobile-main-viewport" class="flex-1 w-full overflow-y-auto hide-scrollbar relative">
            <x-mobile.trial-banner-and-modal :clinic="$activeClinicForBranding" />
            {{ $slot }}
        </main>

        <!-- Bottom Navigation Bar or Custom Page Footer -->
        <div id="mobile-footer-container" @if (isset($footer)) data-custom-footer="true" @endif class="w-full z-40 flex-shrink-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/60 shadow-[0_-3px_12px_rgba(0,0,0,0.03)] pb-safe-nav {{ (!isset($footer) && ($hideBottomNav ?? false)) ? 'hidden' : '' }}">
            @if (isset($footer))
                {{ $footer }}
            @elseif (!isset($hideBottomNav) || !$hideBottomNav)
                @if (request()->is('mobile/doctor-admin*'))
                    <x-mobile.doctor-bottom-nav :active="$activeTab ?? 'dashboard'"/>
                @else
                    <x-mobile.bottom-nav :active="$activeTab ?? 'home'" :clinic="$activeClinicForBranding"/>
                @endif
            @endif
        </div>

        <!-- Global Sliding Side Drawer -->
        <div id="mobile-drawer-container">
            @if (!isset($hideBottomNav) || !$hideBottomNav)
                <x-mobile.side-drawer :activeTab="$activeTab ?? 'home'" :clinic="$activeClinicForBranding"/>
            @endif
        </div>

        <!-- Page Modals Slot -->
        <div id="mobile-modals-container">
            {{ $modals ?? '' }}
        </div>

        <!-- In-App Toast & Alerts Floating Container -->
        <div id="toast-container" class="absolute top-14 left-3 right-3 z-[110] pointer-events-none flex flex-col gap-2 items-center"></div>

        <!-- 💓 Medical Heartbeat Pulse Page Transition Loader -->
        <x-mobile.pulse-loader />

    </div>
@endif

@if(app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled())
<!-- Global Language Switcher Modal (Fixed Bottom Sheet across Viewport) -->
<x-mobile.language-switcher-modal/>
@endif

<!-- Global App Version Check & Force Update Modal -->
<x-mobile.app-update-modal />

<!-- Steps so pushes arrive while the app is closed (OPPO, Xiaomi, ...) -->
@include('mobile.partials.background-guide')

<!-- Additional Page Scripts -->
<div id="mobile-page-scripts">
    @stack('scripts')
</div>
</body>
</html>
