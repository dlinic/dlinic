@props([
    'patientName' => 'محمد عبد الله',
    'patientFileNo' => '#8472',
    'patientAvatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=150&auto=format&fit=crop&q=80',
    'doctorName' => 'د. أحمد خليل',
    'activeTab' => 'home',
])

{{--
    ==============================================================================
    🌟 القائمة الجانبية المنزلقة الفاخرة (Self-Contained Guaranteed Side Drawer)
    ==============================================================================
--}}

<style>
    #side-drawer-container {
        position: absolute;
        inset: 0;
        z-index: 70;
        pointer-events: none;
        overflow: hidden;
    }
    #side-drawer-container #drawer-backdrop {
        position: absolute;
        inset: 0;
        background-color: rgba(2, 6, 23, 0.65);
        backdrop-filter: blur(4px);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }
    #side-drawer-container #drawer-panel {
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        width: 290px;
        max-width: 85%;
        transform: translateX(100%);
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        z-index: 10;
        overflow: hidden;
    }
    #side-drawer-container.open {
        pointer-events: auto !important;
    }
    #side-drawer-container.open #drawer-backdrop {
        opacity: 1 !important;
        pointer-events: auto !important;
    }
    #side-drawer-container.open #drawer-panel {
        transform: translateX(0) !important;
    }
</style>

<div id="side-drawer-container">
    
    <!-- 🔹 1. خلفية معتمة عند الفتح (Solid Backdrop) -->
    <div id="drawer-backdrop" onclick="window.closeClinicDrawer()"></div>

    <!-- 🔹 2. لوحة القائمة المنزلقة من اليمين (Sliding Drawer Panel) -->
    <aside id="drawer-panel" class="bg-clinic-card text-clinic-text shadow-[-10px_0_40px_rgba(0,0,0,0.35)] border-l border-clinic-border flex flex-col">
        
        <!-- 🔹 رأس القائمة: كارت المريض التعريفي (Patient Profile Header) -->
        <div class="px-4 py-4 bg-clinic-card border-b border-clinic-border flex items-center justify-between shadow-2xs">
            <a href="/profile" class="flex items-center gap-3 min-w-0 group" title="الانتقال إلى الملف الشخصي">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg ring-2 ring-clinic-primary/15 transition-transform group-hover:scale-105">
                        <img alt="{{ $patientName }}" class="w-full h-full object-cover rounded-full" src="{{ $patientAvatar }}" />
                    </div>
                    <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                </div>
                <div class="text-right min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">{{ $patientName }}</span>
                        <span class="material-symbols-outlined text-[14px] text-clinic-muted group-hover:text-clinic-primary transition-colors">chevron_left</span>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 mt-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                        <span>ملف طبي {{ $patientFileNo }}</span>
                    </span>
                </div>
            </a>

            <!-- زر الإغلاق المصغر الأنيق -->
            <button id="close-drawer-btn" type="button" onclick="window.closeClinicDrawer()" title="إغلاق القائمة" class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary hover:text-white text-clinic-muted flex items-center justify-center transition-all duration-200 active:scale-90 shrink-0 border border-clinic-border shadow-2xs group cursor-pointer">
                <span class="material-symbols-outlined text-[16px] transition-transform group-hover:rotate-90">close</span>
            </button>
        </div>

        <!-- 🔹 قائمة الروابط والخدمات (Navigation Links) -->
        <div class="flex-1 overflow-y-auto px-4 py-3 space-y-2 text-right font-bold hide-scrollbar">
            
            <!-- 1. الرئيسية -->
            <a href="/home" class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'home' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'home' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]">home</span>
                    </div>
                    <span class="text-xs">الرئيسية</span>
                </div>
                @if ($activeTab !== 'home')
                    <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
                @endif
            </a>

            <!-- 2. ملفي الطبي -->
            <a href="/profile" class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'profile' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'profile' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]">clinical_notes</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">ملفي الطبي والسجل الصحي</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>

            <!-- 3. حجز كشف واستشارة -->
            <a href="/booking" class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'booking' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'booking' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">حجز كشف واستشارة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>

            <!-- 4. روشتاتي والأدوية النشطة -->
            <a href="/profile" class="group flex items-center justify-between p-3 rounded-2xl hover:bg-clinic-bg-subtle text-clinic-text transition-all duration-200 border border-transparent hover:border-clinic-border/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary transition-colors flex items-center justify-center border border-clinic-border/50">
                        <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">روشتاتي والأدوية النشطة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>

            <!-- 5. رسم القلب والتحاليل -->
            <a href="/profile" class="group flex items-center justify-between p-3 rounded-2xl hover:bg-clinic-bg-subtle text-clinic-text transition-all duration-200 border border-transparent hover:border-clinic-border/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary transition-colors flex items-center justify-center border border-clinic-border/50">
                        <span class="material-symbols-outlined text-[18px]">ecg_heart</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">رسم القلب والتحاليل</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>

            <!-- 6. فروع ومواعيد العيادة -->
            <a href="/booking" class="group flex items-center justify-between p-3 rounded-2xl hover:bg-clinic-bg-subtle text-clinic-text transition-all duration-200 border border-transparent hover:border-clinic-border/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary transition-colors flex items-center justify-center border border-clinic-border/50">
                        <span class="material-symbols-outlined text-[18px]">location_on</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">فروع ومواعيد العيادة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>
            
            <div class="my-2.5 border-t border-clinic-border/60"></div>

            <!-- 7. اتصل بسكرتارية العيادة (Elevated Green CTA) -->
            <a href="tel:01000000000" class="group flex items-center justify-between p-3 rounded-2xl bg-gradient-to-l from-emerald-50 to-transparent hover:bg-emerald-50 dark:from-emerald-500/10 dark:hover:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 transition-all duration-200 border border-emerald-500/20 shadow-2xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform">
                        <span class="material-symbols-outlined text-[18px]">call</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">اتصل بسكرتارية العيادة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-emerald-500 opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200">arrow_back</span>
            </a>
        </div>

        <!-- 🔹 أسفل المنيو: براند العيادة وتسجيل الخروج (Footer) -->
        <div class="p-3.5 bg-clinic-card border-t border-clinic-border flex items-center justify-between gap-2 shadow-sm">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[17px]">stethoscope</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-[11px] font-extrabold text-clinic-text truncate">عيادة {{ $doctorName }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium truncate">استشارات ورعاية متخصصة</span>
                </div>
            </div>

            <a href="/login" class="text-rose-500 hover:text-white bg-rose-50 hover:bg-rose-500 dark:bg-rose-500/10 dark:hover:bg-rose-500 px-3 py-1.5 rounded-xl text-[11px] font-bold flex items-center gap-1 transition-all duration-200 border border-rose-200/60 dark:border-rose-500/30 shadow-2xs active:scale-95 shrink-0" title="تسجيل الخروج">
                <span>خروج</span>
                <span class="material-symbols-outlined text-[14px]">logout</span>
            </a>
        </div>
    </aside>
</div>

<script>
    // الدوال البرمجية العامة المباشرة لفتح وغلق القائمة عبر كلاس open الموثوق
    window.openClinicDrawer = function() {
        const container = document.getElementById('side-drawer-container');
        if (container) container.classList.add('open');
    };

    window.closeClinicDrawer = function() {
        const container = document.getElementById('side-drawer-container');
        if (container) container.classList.remove('open');
    };

    window.toggleClinicDrawer = function() {
        const container = document.getElementById('side-drawer-container');
        if (container) container.classList.toggle('open');
    };

    // إغلاق بمفتاح Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') window.closeClinicDrawer();
    });
</script>
