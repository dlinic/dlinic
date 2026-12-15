@props([
    'title' => 'Dlinic - رعاية صحية أقرب إليك',
    'activeTab' => 'home',
    'hideBottomNav' => false,
])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    <!-- Dlinic Favicon Suite -->
    <link rel="icon" type="image/png" sizes="32x32" href="/favicons/dlinic/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicons/dlinic/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicons/dlinic/favicon-180x180.png">

    <!-- Fonts: Cairo + Inter + Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/mobile/app.js'])

    <style>
        body {
            font-family: 'Cairo', sans-serif;
        }

        /* Bottom Safe-Area Insets for Android Navigation */
        .pb-safe-nav {
            padding-bottom: max(env(safe-area-inset-bottom, 0px), var(--safe-area-inset-bottom, 0px), 16px);
        }
        @media (min-width: 640px) {
            .pb-safe-nav {
                padding-bottom: 0px !important;
            }
        }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body class="bg-[#EDF4FA] min-h-screen py-0 sm:py-6 antialiased text-dlinic-text select-none flex items-center justify-center">

    <!-- 🌟 Master Workspace Container: Side Navigator + Phone Simulator -->
    <div class="flex items-center justify-center gap-6 w-full max-w-7xl mx-auto px-4">
        
        <!-- 1. Desktop Sidebar Navigation for Dlinic -->
        <x-dlinic.desktop-sidebar />

        <!-- 2. Mobile Device Simulator Shell -->
        <div class="relative w-full sm:w-[412px] h-screen sm:h-[880px] bg-dlinic-bg sm:rounded-[48px] sm:shadow-[0_20px_60px_rgba(8,117,209,0.18)] sm:border-[10px] sm:border-slate-800 flex flex-col overflow-hidden flex-shrink-0 transition-colors">
            
            <!-- Simulator Status Bar & Dynamic Island (Desktop Preview Mode) -->
            <header class="hidden sm:flex items-center justify-between px-6 pt-3 pb-2 w-full bg-dlinic-card border-b border-dlinic-border/60 select-none flex-shrink-0 z-50 transition-colors">
                <!-- Simulated Clock -->
                <span class="text-xs font-bold text-dlinic-text font-mono" id="sim-clock">09:41</span>
                <!-- Camera Notch -->
                <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                    <span class="w-2 h-2 rounded-full bg-blue-950"></span>
                </div>
                <!-- Status Icons -->
                <div class="flex items-center gap-1.5 text-dlinic-text">
                    <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                    <span class="material-symbols-outlined text-[14px]">wifi</span>
                    <span class="material-symbols-outlined text-[16px]">battery_full</span>
                </div>
            </header>

            <!-- Main Scrollable Viewport -->
            <main class="flex-1 w-full overflow-y-auto hide-scrollbar relative">
                {{ $slot }}
            </main>

            <!-- Bottom Navigation Bar -->
            @if (!isset($hideBottomNav) || !$hideBottomNav)
                <div class="w-full z-40 flex-shrink-0 bg-dlinic-card pb-safe-nav transition-colors">
                    <x-dlinic.bottom-nav :active="$activeTab ?? 'home'" />
                    <!-- Mobile Home Indicator -->
                    <div class="hidden sm:flex justify-center pb-2 bg-dlinic-card transition-colors">
                        <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                    </div>
                </div>
            @endif

            <!-- In-App Toast & Alerts Floating Container -->
            <div id="toast-container" class="absolute top-14 left-3 right-3 z-[80] pointer-events-none flex flex-col gap-2 items-center"></div>

        </div>

    </div>

    <!-- Additional Page Scripts -->
    @stack('scripts')
</body>
</html>
