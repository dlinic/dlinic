<x-mobile.layout :activeTab="'home'">
    <x-slot:title>المرحلة 0: دليل الأساسيات ونظام التصميم</x-slot:title>

    <!-- 1. Header with all features enabled -->
    <x-mobile.header 
        title="مجمع الأمل الطبي للأطفال"
        subtitle="دليل الأساسيات والمكونات المشتركة"
        :showThemeToggle="false"
        :showNotifications="true"
        :showMenu="true"
    />

    <!-- 2. Main Showcase Scrollable Content -->
    <div class="p-4 space-y-6 pb-12 text-right">

        <!-- 🔹 Hero Showcase Banner -->
        <div class="mesh-gradient rounded-3xl p-5 text-white relative overflow-hidden shadow-lg border border-white/15 space-y-3">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[11px] font-extrabold border border-white/20">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>المرحلة 0: الأساسيات والبنية المشتركة</span>
            </div>
            <h2 class="text-base font-black tracking-tight">نظام التصميم والمكونات الموحدة (Design System)</h2>
            <p class="text-xs text-white/90 font-medium leading-relaxed">
                هذه الصفحة تعرض وتختبر كافة اللبنات الأساسية لواجهات الموبايل، وتضمن تطابق الألوان، الخطوط، الأيقونات، والتفاعلات الحية مع Storybook بنسبة 100%.
            </p>
        </div>

        <!-- 🔹 1. Dynamic Color Swatches & Tokens -->
        <div class="space-y-3">
            <x-mobile.section-title title="بالتة الألوان وتوكنز الثيم (Dynamic Tokens)" icon="palette" />
            
            <div class="grid grid-cols-2 gap-2.5">
                <!-- Primary -->
                <div class="p-3 rounded-2xl bg-clinic-card border border-clinic-border shadow-xs flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary shrink-0 shadow-xs"></div>
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-clinic-text block truncate">الأزرق الأساسي</span>
                        <span class="text-[10px] text-clinic-muted font-mono block">clinic-primary</span>
                    </div>
                </div>

                <!-- Accent (Teal) -->
                <div class="p-3 rounded-2xl bg-clinic-card border border-clinic-border shadow-xs flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-clinic-accent shrink-0 shadow-xs"></div>
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-clinic-text block truncate">التيل الفيروزي</span>
                        <span class="text-[10px] text-clinic-muted font-mono block">clinic-accent</span>
                    </div>
                </div>

                <!-- Success -->
                <div class="p-3 rounded-2xl bg-clinic-card border border-clinic-border shadow-xs flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-clinic-success shrink-0 shadow-xs"></div>
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-clinic-text block truncate">الأخضر التأكيدي</span>
                        <span class="text-[10px] text-clinic-muted font-mono block">clinic-success</span>
                    </div>
                </div>

                <!-- Warning -->
                <div class="p-3 rounded-2xl bg-clinic-card border border-clinic-border shadow-xs flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-clinic-warning shrink-0 shadow-xs"></div>
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-clinic-text block truncate">البرتقالي التحذيري</span>
                        <span class="text-[10px] text-clinic-muted font-mono block">clinic-warning</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔹 2. Card Elevation & Gradients -->
        <div class="space-y-3">
            <x-mobile.section-title title="التدرجات وتأثيرات الإضاءة (Glow & Gradients)" icon="auto_awesome" />
            
            <div class="space-y-2.5">
                <div class="clinic-glow-primary p-4 rounded-2xl shadow-xs">
                    <h3 class="text-xs font-bold text-clinic-text">Clinic Primary Glow Card</h3>
                    <p class="text-[11px] text-clinic-muted mt-0.5">تدرج خفيف للأزرق الملكي مع خلفية الكارت المتناسقة</p>
                </div>

                <div class="clinic-glow-accent p-4 rounded-2xl shadow-xs">
                    <h3 class="text-xs font-bold text-clinic-text">Clinic Accent Glow Card</h3>
                    <p class="text-[11px] text-clinic-muted mt-0.5">تدرج هادئ للون التيل الطبي</p>
                </div>

                <div class="clinic-patient-gradient p-4 rounded-2xl text-white shadow-md">
                    <h3 class="text-xs font-bold text-white">Patient Gradient Card</h3>
                    <p class="text-[11px] text-white/90 mt-0.5">تدرج بطاقة المريض الشامل</p>
                </div>
            </div>
        </div>

        <!-- 🔹 3. Typography & Cairo Font Scale -->
        <div class="space-y-3">
            <x-mobile.section-title title="سلّم الخطوط والنصوص (Cairo Typography)" icon="text_fields" />
            
            <div class="bg-clinic-card p-4 rounded-2xl border border-clinic-border shadow-xs space-y-2.5">
                <p class="text-lg font-black text-clinic-text leading-tight">خط عريض جداً (Cairo Black 900) - عنوان رئيسي</p>
                <p class="text-base font-extrabold text-clinic-text">خط عريض (Cairo ExtraBold 800) - عناوين الكروت</p>
                <p class="text-sm font-bold text-clinic-text">خط سميك (Cairo Bold 700) - نصوص الأزرار والتصنيفات</p>
                <p class="text-xs font-semibold text-clinic-muted">خط متوسط (Cairo SemiBold 600) - البيانات الفرعية</p>
                <p class="text-[11px] font-normal text-clinic-subtle">خط عادي (Cairo Regular 400) - الملاحظات والشروط</p>
            </div>
        </div>

        <!-- 🔹 4. Material Symbols Icons Suite -->
        <div class="space-y-3">
            <x-mobile.section-title title="حزمة الأيقونات الطبية السريعة (Material Symbols)" icon="category" />
            
            <div class="bg-clinic-card p-4 rounded-2xl border border-clinic-border shadow-xs">
                <div class="grid grid-cols-5 gap-3 text-center">
                    <div class="p-2 rounded-xl bg-clinic-bg-subtle flex flex-col items-center gap-1">
                        <span class="material-symbols-outlined text-clinic-primary text-[22px]">stethoscope</span>
                        <span class="text-[9px] text-clinic-muted">كشف</span>
                    </div>
                    <div class="p-2 rounded-xl bg-clinic-bg-subtle flex flex-col items-center gap-1">
                        <span class="material-symbols-outlined text-clinic-accent text-[22px]">ecg_heart</span>
                        <span class="text-[9px] text-clinic-muted">قلب</span>
                    </div>
                    <div class="p-2 rounded-xl bg-clinic-bg-subtle flex flex-col items-center gap-1">
                        <span class="material-symbols-outlined text-clinic-warning text-[22px]">prescriptions</span>
                        <span class="text-[9px] text-clinic-muted">روشتة</span>
                    </div>
                    <div class="p-2 rounded-xl bg-clinic-bg-subtle flex flex-col items-center gap-1">
                        <span class="material-symbols-outlined text-clinic-success text-[22px]">vaccines</span>
                        <span class="text-[9px] text-clinic-muted">تطعيم</span>
                    </div>
                    <div class="p-2 rounded-xl bg-clinic-bg-subtle flex flex-col items-center gap-1">
                        <span class="material-symbols-outlined text-rose-500 text-[22px]">emergency</span>
                        <span class="text-[9px] text-clinic-muted">طوارئ</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔹 5. Reusable Atomic Buttons & Actions -->
        <div class="space-y-3">
            <x-mobile.section-title title="أزرار الأيقونات والتنبيهات (Icon Buttons)" icon="smart_button" />
            
            <div class="bg-clinic-card p-4 rounded-2xl border border-clinic-border shadow-xs flex items-center justify-around">
                <x-mobile.icon-button icon="notifications" title="إشعار نشط" :badge="true" variant="soft" />
                <x-mobile.icon-button icon="favorite" title="المفضلة" variant="accent-soft" />
                <x-mobile.icon-button icon="share" title="مشاركة" variant="subtle" />
                <x-mobile.icon-button icon="tune" title="تصفية" variant="soft" />
            </div>
        </div>

        <!-- 🔹 6. Live Interactive Toasts Trigger -->
        <div class="space-y-3">
            <x-mobile.section-title title="اختبار التنبيهات المنبثقة التفاعلية (Native Toasts)" icon="notifications_active" />
            
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" 
                        data-action="toast-success" 
                        class="p-3 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-300/40 text-xs font-bold flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>تنبيه نجاح</span>
                </button>

                <button type="button" 
                        data-action="toast-warning" 
                        class="p-3 rounded-2xl bg-amber-50 hover:bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300/40 text-xs font-bold flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">warning</span>
                    <span>تنبيه تحذير</span>
                </button>

                <button type="button" 
                        data-action="toast-error" 
                        class="p-3 rounded-2xl bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-300/40 text-xs font-bold flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>تنبيه خطأ</span>
                </button>

                <button type="button" 
                        data-action="toast-info" 
                        class="p-3 rounded-2xl bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 border border-blue-300/40 text-xs font-bold flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                    <span>تنبيه معلومة</span>
                </button>
            </div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}" type="module">
        import { initTheme, toggleThemeMode } from '/resources/js/mobile/services/themeManager.js';
        import { initDrawer } from '/resources/js/mobile/services/drawerManager.js';
        import { initSimulatorClock } from '/resources/js/mobile/services/simulatorClock.js';
        import { showToast } from '/resources/js/mobile/services/toastManager.js';

        document.addEventListener('DOMContentLoaded', () => {
            initTheme();
            initDrawer();
            initSimulatorClock();

            // Theme Toggle Button
            const toggleBtn = document.getElementById('theme-toggle-btn');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    toggleThemeMode();
                    const isDark = document.documentElement.classList.contains('dark');
                    const icon = document.getElementById('theme-icon');
                    if (icon) icon.textContent = isDark ? 'light_mode' : 'dark_mode';
                });
            }

            // Interactive Toast Triggers
            document.querySelectorAll('[data-action^="toast-"]').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const action = btn.dataset.action;
                    if (action === 'toast-success') {
                        showToast({ type: 'success', title: 'تم الحجز بنجاح', message: 'تم تأكيد موعد كشفك مع د. أحمد وإرسال تذكرة الحجز.' });
                    } else if (action === 'toast-warning') {
                        showToast({ type: 'warning', title: 'تنبيه بالموعد', message: 'يرجى الحضور قبل موعد الكشف بـ 15 دقيقة لإجراء الفحص المبدئي.' });
                    } else if (action === 'toast-error') {
                        showToast({ type: 'error', title: 'فشل العملية', message: 'لم يتم حفظ البيانات، يرجى التأكد من اتصال الإنترنت والمحاولة ثانية.' });
                    } else if (action === 'toast-info') {
                        showToast({ type: 'info', title: 'تحديث الطبيب', message: 'تمت إضافة فرع جديد للعيادة في منطقة المعادي.' });
                    }
                });
            });
        });
    </script>
    @endpush
</x-mobile.layout>
