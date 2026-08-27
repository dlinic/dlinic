@props([
    'patientName' => 'محمد عبد الله',
    'patientFileNo' => '#8472',
    'patientAvatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=150&auto=format&fit=crop&q=80',
    'doctorName' => 'د. أحمد خليل',
    'activeTab' => 'home',
])

{{--
    ==============================================================================
    🌟 Unified Mobile Side Drawer Component
    Pure Tailwind CSS sliding navigation drawer, driven by drawerManager.js
    ==============================================================================
--}}
<div id="side-drawer-container" 
     role="dialog" 
     aria-modal="true" 
     aria-hidden="true" 
     aria-label="القائمة الجانبية للعيادة"
     class="hidden absolute inset-0 z-[60] pointer-events-none overflow-hidden transition-all duration-300">
    
    <!-- 1. Backdrop Overlay (Closes drawer on tap) -->
    <div data-drawer-backdrop
         class="absolute inset-0 bg-slate-950/65 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300 ease-out cursor-pointer z-10"></div>

    <!-- 2. Sliding Panel (RTL Drawer) -->
    <aside data-drawer-panel
           class="absolute top-0 right-0 bottom-0 w-[290px] max-w-[85%] bg-clinic-card text-clinic-text shadow-[-10px_0_40px_rgba(0,0,0,0.35)] border-l border-clinic-border flex flex-col z-20 overflow-hidden transform translate-x-full transition-transform duration-300 ease-out">
        
        <!-- Drawer Header: Patient Profile Card -->
        <div class="px-4 py-4 bg-clinic-card border-b border-clinic-border flex items-center justify-between shadow-2xs">
            <a href="/mobile/profile" class="flex items-center gap-3 min-w-0 group" title="الانتقال إلى الملف الشخصي" aria-label="الملف الشخصي للمريض">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg ring-2 ring-clinic-primary/15 transition-transform group-hover:scale-105">
                        <img alt="{{ $patientName }}" class="w-full h-full object-cover rounded-full" src="{{ $patientAvatar }}" />
                    </div>
                    <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card" title="نشط"></span>
                </div>
                <div class="text-right min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">{{ $patientName }}</span>
                        <span class="material-symbols-outlined text-[14px] text-clinic-muted group-hover:text-clinic-primary transition-colors" aria-hidden="true">chevron_left</span>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 mt-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                        <span>ملف طبي {{ $patientFileNo }}</span>
                    </span>
                </div>
            </a>

            <!-- Close Drawer Button -->
            <button data-drawer-close
                    type="button" 
                    title="إغلاق القائمة" 
                    aria-label="إغلاق القائمة الجانبية"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary hover:text-white text-clinic-muted flex items-center justify-center transition-all duration-200 active:scale-90 shrink-0 border border-clinic-border shadow-2xs group cursor-pointer">
                <span class="material-symbols-outlined text-[16px] transition-transform group-hover:rotate-90" aria-hidden="true">close</span>
            </button>
        </div>

        <!-- Drawer Navigation Links -->
        <nav aria-label="روابط القائمة الجانبية" class="flex-1 overflow-y-auto px-4 py-3 space-y-2 text-right font-bold hide-scrollbar">
            
            <!-- 1. Home -->
            <a href="/mobile/home" 
               aria-current="{{ $activeTab === 'home' ? 'page' : 'false' }}"
               class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'home' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'home' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
                    </div>
                    <span class="text-xs">الرئيسية</span>
                </div>
                @if ($activeTab !== 'home')
                    <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
                @endif
            </a>

            <!-- 2. Medical Record & History -->
            <a href="/mobile/profile" 
               aria-current="{{ $activeTab === 'profile' ? 'page' : 'false' }}"
               class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'profile' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'profile' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">clinical_notes</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">ملفي الطبي والسجل الصحي</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
            </a>

            <!-- 3. Book Consultation -->
            <a href="/mobile/booking" 
               aria-current="{{ $activeTab === 'booking' ? 'page' : 'false' }}"
               class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'booking' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'booking' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_month</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">حجز كشف واستشارة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
            </a>

            <!-- 4. Prescriptions & Active Medications -->
            <a href="/mobile/profile" 
               class="group flex items-center justify-between p-3 rounded-2xl hover:bg-clinic-bg-subtle text-clinic-text transition-all duration-200 border border-transparent hover:border-clinic-border/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary transition-colors flex items-center justify-center border border-clinic-border/50">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">prescriptions</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">روشتاتي والأدوية النشطة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
            </a>

            <!-- 5. ECG & Lab Tests -->
            <a href="/mobile/profile" 
               class="group flex items-center justify-between p-3 rounded-2xl hover:bg-clinic-bg-subtle text-clinic-text transition-all duration-200 border border-transparent hover:border-clinic-border/60">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary transition-colors flex items-center justify-center border border-clinic-border/50">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">ecg_heart</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">رسم القلب والتحاليل</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
            </a>

            <!-- 6. Clinic Branches & Hours -->
            <a href="/mobile/doctor-profile" 
               aria-current="{{ $activeTab === 'doctor-profile' ? 'page' : 'false' }}"
               class="group flex items-center justify-between p-3 rounded-2xl {{ $activeTab === 'doctor-profile' ? 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shadow-xs' : 'hover:bg-clinic-bg-subtle text-clinic-text border border-transparent hover:border-clinic-border/60' }} transition-all duration-200">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $activeTab === 'doctor-profile' ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25' : 'bg-clinic-bg-subtle text-clinic-muted group-hover:bg-clinic-primary-soft group-hover:text-clinic-primary border border-clinic-border/50' }} flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200">فروع ومواعيد العيادة</span>
                </div>
                @if ($activeTab !== 'doctor-profile')
                    <span class="material-symbols-outlined text-[16px] text-clinic-muted/30 group-hover:text-clinic-primary opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
                @endif
            </a>
            
            <div class="my-2.5 border-t border-clinic-border/60"></div>

            <!-- 7. Call Clinic Secretary CTA -->
            <a href="tel:01000000000" 
               class="group flex items-center justify-between p-3 rounded-2xl bg-clinic-success-light text-clinic-success transition-all duration-200 border border-clinic-success/20 shadow-2xs hover:bg-clinic-success hover:text-white">
                <div class="flex items-center gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-success text-white group-hover:bg-white group-hover:text-clinic-success flex items-center justify-center shadow-md shadow-clinic-success/20 group-hover:scale-105 transition-all">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">call</span>
                    </div>
                    <span class="text-xs group-hover:-translate-x-1 transition-transform duration-200 font-bold">اتصل بسكرتارية العيادة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] opacity-0 group-hover:opacity-100 group-hover:-translate-x-1 transition-all duration-200" aria-hidden="true">arrow_back</span>
            </a>
        </nav>

        <!-- Drawer Footer: Clinic Branding & Logout -->
        <footer class="p-3.5 bg-clinic-card border-t border-clinic-border flex items-center justify-between gap-2 shadow-sm">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">stethoscope</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-[11px] font-extrabold text-clinic-text truncate">عيادة {{ $doctorName }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium truncate">استشارات ورعاية متخصصة</span>
                </div>
            </div>

            <a href="/mobile/login" 
               aria-label="تسجيل الخروج من التطبيق"
               class="text-clinic-danger bg-clinic-danger-light hover:bg-clinic-danger hover:text-white px-3 py-1.5 rounded-xl text-[11px] font-bold flex items-center gap-1 transition-all duration-200 border border-clinic-danger/20 shadow-2xs active:scale-95 shrink-0" 
               title="تسجيل الخروج">
                <span>خروج</span>
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">logout</span>
            </a>
        </footer>
    </aside>
</div>
