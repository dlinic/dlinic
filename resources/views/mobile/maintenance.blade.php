<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ __('mobile.system.maintenance_title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', 'Tajawal', sans-serif;
        }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4 selection:bg-emerald-500 selection:text-white">
    <div class="max-w-md w-full bg-white rounded-3xl p-6 text-center shadow-lg border border-slate-100 space-y-5">
        <div class="w-20 h-20 mx-auto rounded-3xl bg-amber-50 text-amber-500 flex items-center justify-center border border-amber-200/60 shadow-xs">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
            </svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 bg-amber-100/70 text-amber-800 text-xs font-bold rounded-full">
                {{ __('mobile.system.maintenance_badge') }}
            </span>
            <h1 class="text-xl font-extrabold text-slate-800">
                {{ __('mobile.system.maintenance_heading') }}
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                {{ $maintenanceMessage ?? __('mobile.system.maintenance_default_msg') }}
            </p>
        </div>

        @if(!empty($endTime))
            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200/60 text-xs text-slate-700">
                <span class="font-bold text-slate-900">{{ __('mobile.system.expected_return') }}</span>
                <span class="block mt-0.5 text-emerald-600 font-semibold">{{ $endTime }}</span>
            </div>
        @endif

        <div class="pt-2">
            <button data-on-click="window.location.reload()" class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.98] text-white font-bold rounded-2xl shadow-sm transition-all text-sm flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>{{ __('mobile.system.retry_now') }}</span>
            </button>
        </div>

        <p class="text-[11px] text-slate-400">{{ __('mobile.system.support_team_footer') }}</p>
    </div>
</body>
</html>
