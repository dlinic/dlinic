@php
    // Files the service worker keeps on the phone so this page (and its QR reader) opens with no internet.
    $precache = [];
    $manifestPath = public_path('build/manifest.json');
    if (is_file($manifestPath)) {
        // Only what this page loads: the app's styles and script, the files they import, and
        // what they load on demand (the QR reader). Not every page of the app.
        $manifest = (array) json_decode((string) file_get_contents($manifestPath), true);
        $seen = [];
        $walk = function (string $key) use (&$walk, &$seen, &$precache, $manifest): void {
            if (isset($seen[$key]) || ! isset($manifest[$key])) {
                return;
            }
            $seen[$key] = true;
            $entry = $manifest[$key];
            foreach (array_merge([$entry['file'] ?? null], $entry['css'] ?? []) as $file) {
                if ($file && preg_match('/\.(js|css)$/', $file)) {
                    $precache[] = '/build/'.ltrim($file, '/');
                }
            }
            foreach (array_merge($entry['imports'] ?? [], $entry['dynamicImports'] ?? []) as $next) {
                $walk($next);
            }
        };
        $walk('resources/css/app.css');
        $walk('resources/js/mobile/app.js');
        $walk('resources/js/csp-actions.js');
    }
    foreach (['ar', 'en'] as $locale) {
        $precache[] = parse_url(\App\Http\Controllers\Mobile\MobileTranslationsController::url($locale), PHP_URL_PATH)
            .'?'.parse_url(\App\Http\Controllers\Mobile\MobileTranslationsController::url($locale), PHP_URL_QUERY);
    }
    $precache = array_values(array_unique($precache));
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.offline.page_title') }}</x-slot:title>

    <div id="offline-page-root" data-offline-page class="min-h-[80vh] bg-clinic-bg px-4 pt-6 pb-10 space-y-5">
        <section class="text-center space-y-3">
            <div class="w-20 h-20 mx-auto rounded-3xl bg-rose-50 dark:bg-rose-500/10 border border-rose-100 dark:border-rose-500/20 flex items-center justify-center">
                <span class="material-symbols-outlined text-[40px] text-rose-500" aria-hidden="true">wifi_off</span>
            </div>
            <h1 class="text-lg font-black text-clinic-text">{{ __('mobile.offline.title') }}</h1>
            <p class="text-xs font-semibold text-clinic-muted max-w-[300px] mx-auto leading-relaxed">{{ __('mobile.offline.subtitle') }}</p>
            <button type="button" id="offline-retry"
                    class="mx-auto mt-1 inline-flex items-center gap-2 rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white shadow-lg shadow-clinic-primary/25 active:scale-[0.98]">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                <span>{{ __('mobile.offline.retry') }}</span>
            </button>
        </section>

        {{-- Clinic team: check tickets with no internet --}}
        <section id="offline-staff" class="hidden space-y-3">
            <div class="rounded-3xl border border-clinic-border bg-clinic-card p-4 space-y-3">
                <div>
                    <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.offline.scan_title') }}</h2>
                    <p class="text-[11px] font-semibold text-clinic-muted leading-relaxed mt-1">{{ __('mobile.offline.scan_hint') }}</p>
                </div>
                <button type="button" id="offline-scan"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-clinic-primary py-3 text-xs font-black text-white active:scale-[0.98]">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span>
                    <span>{{ __('mobile.offline.scan_button') }}</span>
                </button>
                <div id="offline-scan-result" aria-live="polite"></div>
            </div>
            <div id="offline-pending" class="hidden rounded-3xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 space-y-2">
                <h3 class="text-xs font-black text-amber-800 dark:text-amber-300">{{ __('mobile.offline.pending_title') }}</h3>
                <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-300/80">{{ __('mobile.offline.pending_hint') }}</p>
                <ul id="offline-pending-list" class="space-y-1.5"></ul>
            </div>
        </section>

        {{-- Patient: upcoming bookings saved on this phone --}}
        <section id="offline-patient" class="hidden space-y-3">
            <div class="flex items-baseline justify-between px-1">
                <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.offline.my_bookings') }}</h2>
                <span id="offline-saved-at" class="text-[10px] font-bold text-clinic-subtle"></span>
            </div>
            <div id="offline-bookings" class="space-y-3"></div>
        </section>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}" type="application/json" id="offline-precache">@json($precache)</script>
</x-mobile.layout>
