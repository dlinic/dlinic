@props([
    'title' => 'Dlinic - عيادة د. أحمد',
    'activeTab' => 'home',
    'hideBottomNav' => false,
])
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="bg-slate-950 dark" style="background-color: #020617; color-scheme: dark;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020617">
    <meta name="color-scheme" content="dark">
    <meta name="view-transition" content="same-origin">
    <title>{{ $title }}</title>

    <!-- 🚀 Critical Inline Styles to Kill White Flash Instantly -->
    <script>
        (function() {
            try {
                const savedMode = localStorage.getItem('myclinic_theme_mode');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedMode === 'dark' || (!savedMode && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else if (savedMode === 'light') {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        /* Force dark canvas before any external CSS or fonts are downloaded */
        :root, html, body {
            background-color: #020617 !important;
            color-scheme: dark !important;
        }
        @view-transition {
            navigation: auto;
        }
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 0.15s;
            animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>

    <!-- Preconnect & Fast Google Fonts for Arabic Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    <!-- Vite Assets (Tailwind CSS + Dedicated Mobile Vanilla JS Bundle) -->
    @vite(['resources/css/app.css', 'resources/js/mobile/app.js'])
</head>
<body class="bg-[#EDF4FA] min-h-screen py-0 sm:py-6 antialiased text-clinic-text select-none flex items-center justify-center">

    <!-- 🌟 Master Workspace Container: Side Navigator + Phone Simulator -->
    <div class="flex items-center justify-center gap-6 w-full max-w-7xl mx-auto px-4">
        
        <!-- 1. Desktop Sidebar Navigation (Beside Simulator on Blue Background) -->
        <x-mobile.desktop-screens-sidebar />

        <!-- 2. Mobile Device Simulator Shell -->
        <div id="phone-simulator-shell" class="relative w-full sm:w-[412px] h-screen sm:h-[880px] bg-clinic-bg sm:rounded-[48px] sm:shadow-[0_25px_70px_rgba(0,0,0,0.5)] sm:border-[10px] sm:border-slate-800 flex flex-col overflow-hidden flex-shrink-0">
            
            <!-- Simulator Status Bar & Dynamic Island (Desktop Preview Mode) -->
            <header class="hidden sm:flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 select-none flex-shrink-0 z-50 relative">
                <!-- In-app Subtle Navigation Progress Bar -->
                <div id="simulator-progress-bar" class="absolute bottom-0 left-0 right-0 h-0.5 bg-clinic-primary transform scale-x-0 transition-transform duration-200 origin-left"></div>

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
                {{ $slot }}
            </main>

            <!-- Bottom Navigation Bar or Custom Page Footer -->
            <div id="mobile-footer-container" class="w-full z-40 flex-shrink-0">
                @if (isset($footer))
                    {{ $footer }}
                    <!-- Mobile Home Indicator -->
                    <div class="hidden sm:flex justify-center pb-2 bg-clinic-card">
                        <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                    </div>
                @elseif (!isset($hideBottomNav) || !$hideBottomNav)
                    <x-mobile.bottom-nav :active="$activeTab ?? 'home'" />
                    <!-- Mobile Home Indicator -->
                    <div class="hidden sm:flex justify-center pb-2 bg-clinic-card">
                        <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                    </div>
                @endif
            </div>

            <!-- Global Sliding Side Drawer (Only on authenticated app pages) -->
            <div id="mobile-drawer-container">
                @if (!isset($hideBottomNav) || !$hideBottomNav)
                    <x-mobile.side-drawer :activeTab="$activeTab ?? 'home'" />
                @endif
            </div>

            <!-- Page Modals Slot (Contained strictly inside phone frame) -->
            <div id="mobile-modals-container">
                {{ $modals ?? '' }}
            </div>

            <!-- In-App Toast & Alerts Floating Container -->
            <div id="toast-container" class="absolute top-14 left-3 right-3 z-[80] pointer-events-none flex flex-col gap-2 items-center"></div>

        </div>

    </div>

    <!-- Additional Page Scripts -->
    @stack('scripts')
</body>
</html>
