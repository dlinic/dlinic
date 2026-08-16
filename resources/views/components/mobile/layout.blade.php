<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'MyClinic - عيادة د. أحمد' }}</title>

    <!-- Preconnect & Fast Google Fonts for Arabic Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap">

    <!-- Vite Assets (Tailwind CSS + Modern JS) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 min-h-screen py-0 sm:py-6 antialiased text-clinic-text select-none flex items-center justify-center">

    <!-- 📱 Real Mobile Device Simulator Frame -->
    <div class="relative w-full sm:w-[412px] h-screen sm:h-[880px] bg-clinic-bg sm:rounded-[48px] sm:shadow-[0_25px_70px_rgba(0,0,0,0.5)] sm:border-[10px] sm:border-slate-800 flex flex-col overflow-hidden">
        
        <!-- 🔹 1. Phone Dynamic Island / Camera Notch (ثابت تماماً في قمة الموبايل) -->
        <div class="hidden sm:flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 select-none flex-shrink-0 z-50">
            <!-- الساعة -->
            <span class="text-xs font-bold text-clinic-text font-mono" id="sim-clock">09:41</span>
            <!-- النوتش / الكاميرا -->
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <!-- أيقونات الشبكة والبطارية -->
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Main Scrollable Container (كل المحتوى يسكرول أسفل شريط الموبايل) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar relative pb-24">
            {{ $slot }}
        </div>

        <!-- 🔹 3. Bottom Navigation Bar (ثابت في الأسفل) -->
        @if (!isset($hideBottomNav) || !$hideBottomNav)
            <div class="w-full z-40 flex-shrink-0">
                <x-mobile.bottom-nav :active="$activeTab ?? 'home'" />
                <!-- شريط هوم الموبايل السفلي (Home Indicator) -->
                <div class="hidden sm:flex justify-center pb-2 bg-clinic-card">
                    <div class="w-32 h-1 bg-slate-300 dark:bg-slate-700 rounded-full"></div>
                </div>
            </div>
        @endif

        <!-- 🔹 4. القائمة الجانبية المنزلقة (Side Drawer) -->
        <x-mobile.side-drawer :activeTab="$activeTab ?? 'home'" />

    </div>

    <!-- Script لتحديث ساعة الموبايل التفاعلية في السيميلاتور -->
    <script>
        function updateSimClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const clockEl = document.getElementById('sim-clock');
            if (clockEl) clockEl.textContent = `${hours}:${minutes}`;
        }
        setInterval(updateSimClock, 1000);
        updateSimClock();
    </script>

    <!-- Additional Page Scripts -->
    @stack('scripts')
</body>
</html>
