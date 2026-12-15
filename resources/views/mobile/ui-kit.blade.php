<x-mobile.layout :activeTab="'home'">
    <x-slot:title>مكتبة المكونات الموحدة - Mobile UI Kit</x-slot:title>

    <!-- 1. Header with all features enabled -->
    <x-mobile.header 
        title="مجمع الأمل الطبي للأطفال"
        subtitle="مكتبة المكونات الموحدة (UI Kit)"
        :showThemeToggle="false"
        :showNotifications="true"
        :showMenu="true"
    />

    <!-- Quick Jump Sub-Navigation -->
    <div class="bg-clinic-card/95 backdrop-blur-md px-4 py-2 border-b border-clinic-border flex items-center gap-1.5 overflow-x-auto hide-scrollbar sticky top-[65px] z-30 transition-colors shadow-xs">
        <a href="#tokens" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">الألوان والرموز</a>
        <a href="#buttons" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">الأزرار</a>
        <a href="#badges" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">الشارات</a>
        <a href="#inputs" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">المدخلات</a>
        <a href="#cards" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">الكروت</a>
        <a href="#clinical" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted text-[11px] font-bold whitespace-nowrap transition-colors">المكونات الطبية</a>
    </div>

    <!-- 2. Main Showcase Scrollable Content -->
    <div class="p-4 space-y-6 pb-24 text-right">

        <!-- 🔹 Hero Showcase Banner -->
        <div class="clinic-patient-gradient rounded-3xl p-5 text-white relative overflow-hidden shadow-lg border border-white/15 space-y-3">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[11px] font-extrabold border border-white/20">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>المرحلة 0: مكتبة المكونات الموحدة (Mobile UI Kit)</span>
            </div>
            <h2 class="text-base font-black tracking-tight">نظام تصميم واجهات الموبايل الأصلية</h2>
            <p class="text-xs text-white/90 font-medium leading-relaxed">
                مرجع بصري وبرمجي شامل لكافة مكونات Blade المعتمدة في واجهات الموبايل مع دعم الوضع الليلي وتناسق Storybook بنسبة 100%.
            </p>
        </div>

        <!-- 🔹 01. Design Tokens & Colors -->
        <section id="tokens" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="01. بالتة الألوان وتوكنز الثيم (Dynamic Tokens)"
                subtitle="الألوان المعتمدة في Tailwind لنظام الموبايل"
                icon="palette"
            />

            <x-mobile.ui.card padding="md" variant="default" class="space-y-4">
                <div class="grid grid-cols-2 gap-2.5">
                    <!-- Primary -->
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary shrink-0 shadow-xs"></div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block truncate">الأزرق الأساسي</span>
                            <span class="text-[10px] text-clinic-muted font-mono block">clinic-primary</span>
                        </div>
                    </div>

                    <!-- Accent (Teal) -->
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-clinic-accent shrink-0 shadow-xs"></div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block truncate">التيل الفيروزي</span>
                            <span class="text-[10px] text-clinic-muted font-mono block">clinic-accent</span>
                        </div>
                    </div>

                    <!-- Success -->
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-clinic-success shrink-0 shadow-xs"></div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block truncate">الأخضر التأكيدي</span>
                            <span class="text-[10px] text-clinic-muted font-mono block">clinic-success</span>
                        </div>
                    </div>

                    <!-- Warning -->
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-clinic-warning shrink-0 shadow-xs"></div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block truncate">البرتقالي التحذيري</span>
                            <span class="text-[10px] text-clinic-muted font-mono block">clinic-warning</span>
                        </div>
                    </div>
                </div>

                <div>
                    <span class="text-xs font-bold text-clinic-text block mb-2">مقاسات الحواف الدائرية (Geometry)</span>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="p-2.5 rounded-2xl border border-clinic-border bg-clinic-bg-subtle">
                            <span class="text-xs font-bold block text-clinic-text">20px / 2xl</span>
                            <span class="text-[9px] text-clinic-muted">الكروت الرئيسية</span>
                        </div>
                        <div class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle">
                            <span class="text-xs font-bold block text-clinic-text">12px / xl</span>
                            <span class="text-[9px] text-clinic-muted">الأزرار والمدخلات</span>
                        </div>
                        <div class="p-2.5 rounded-full border border-clinic-border bg-clinic-bg-subtle">
                            <span class="text-xs font-bold block text-clinic-text">999px / full</span>
                            <span class="text-[9px] text-clinic-muted">شارات الحالات</span>
                        </div>
                    </div>
                </div>
            </x-mobile.ui.card>
        </section>

        <!-- 🔹 02. Action Buttons -->
        <section id="buttons" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="02. أزرار العمليات (Action Buttons)"
                subtitle="مكون x-mobile.ui.button بجميع متغيراته وأحجامه"
                icon="smart_button"
            />

            <x-mobile.ui.card padding="md" variant="default" class="space-y-3">
                <div class="space-y-2.5">
                    <!-- Primary Full Width -->
                    <x-mobile.ui.button variant="primary" fullWidth icon="calendar_add_on">
                        حجز كشف عيادة (Primary)
                    </x-mobile.ui.button>

                    <!-- Accent Full Width -->
                    <x-mobile.ui.button variant="accent" fullWidth icon="video_camera_front">
                        استشارة فيديو فورية (Accent Teal)
                    </x-mobile.ui.button>

                    <!-- Two Grid Buttons -->
                    <div class="grid grid-cols-2 gap-2">
                        <x-mobile.ui.button variant="secondary" icon="chat">
                            محادثة الطبيب
                        </x-mobile.ui.button>

                        <x-mobile.ui.button variant="outline" icon="share">
                            مشاركة العيادة
                        </x-mobile.ui.button>
                    </div>

                    <!-- Sizes & Icon-only Row -->
                    <div class="pt-1 flex items-center justify-between gap-2 border-t border-clinic-border/60">
                        <div class="flex items-center gap-2">
                            <x-mobile.ui.button variant="ghost" size="sm" icon="help">
                                مساعدة
                            </x-mobile.ui.button>

                            <x-mobile.ui.button variant="danger" size="sm" icon="cancel">
                                إلغاء
                            </x-mobile.ui.button>
                        </div>

                        <!-- Square Icon-Only Buttons -->
                        <div class="flex items-center gap-1.5">
                            <x-mobile.ui.button variant="primary" size="icon" icon="bookmark" title="حفظ" />
                            <x-mobile.ui.button variant="secondary" size="icon" icon="notifications" title="تنبيه" />
                            <x-mobile.ui.button variant="outline" size="icon" icon="favorite" title="إعجاب" />
                        </div>
                    </div>
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-mobile.ui.button variant="primary" icon="calendar_add_on"&amp;gt;حجز موعد&amp;lt;/x-mobile.ui.button&amp;gt;</code>
                </div>
            </x-mobile.ui.card>
        </section>

        <!-- 🔹 03. Badges & Status Pills -->
        <section id="badges" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="03. الشارات وحبوب الحالات (Badges & Pills)"
                subtitle="مكون x-mobile.ui.badge للحالات والتنبيهات الطبية"
                icon="verified"
            />

            <x-mobile.ui.card padding="md" variant="default" class="space-y-3">
                <div class="flex flex-wrap gap-2 items-center">
                    <x-mobile.ui.badge variant="primary" dot>
                        ملف طبي نشط
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="accent" icon="check_circle">
                        طبيب معتمد
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="success" dot>
                        متاح اليوم
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="warning" icon="schedule">
                        قيد الانتظار
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="danger" icon="error">
                        ملغي
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="neutral">
                        عيادة المعادي
                    </x-mobile.ui.badge>

                    <x-mobile.ui.badge variant="outline" icon="local_offer">
                        خصم 15%
                    </x-mobile.ui.badge>
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-mobile.ui.badge variant="accent" icon="check_circle"&amp;gt;طبيب معتمد&amp;lt;/x-mobile.ui.badge&amp;gt;</code>
                </div>
            </x-mobile.ui.card>
        </section>

        <!-- 🔹 04. Inputs & Search -->
        <section id="inputs" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="04. حقول البحث والإدخال (Inputs)"
                subtitle="مكون x-mobile.ui.input مع دعم التسميات، الأيقونات، وحالات الخطأ"
                icon="search"
            />

            <x-mobile.ui.card padding="md" variant="default" class="space-y-3">
                <div class="space-y-3">
                    <!-- Standard Search -->
                    <x-mobile.ui.input
                        label="شريط البحث في العيادة"
                        type="search"
                        icon="search"
                        placeholder="ابحث عن كشف، خدمة، أو روشتة..."
                    />

                    <!-- Text with trailing icon -->
                    <x-mobile.ui.input
                        label="حقل التخصص الطبي"
                        type="text"
                        icon="stethoscope"
                        iconPosition="end"
                        placeholder="اكتب التخصص أو الأعراض..."
                        hint="سيتم تصفية الأطباء المتاحين بناءً على التخصص"
                    />

                    <!-- Small Readonly Input -->
                    <x-mobile.ui.input
                        label="رقم الملف الطبي"
                        type="text"
                        size="sm"
                        value="#8472"
                        readonly
                        icon="badge"
                    />

                    <!-- Input with Validation Error State -->
                    <x-mobile.ui.input
                        label="رقم هاتف المريض"
                        type="tel"
                        value="010123"
                        icon="phone"
                        error="رقم الهاتف يجب أن يتكون من 11 رقماً ويبدأ بـ 01"
                    />
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-mobile.ui.input label="رقم الهاتف" type="tel" icon="phone" /&gt;</code>
                </div>
            </x-mobile.ui.card>
        </section>

        <!-- 🔹 05. Cards & Glow Effects -->
        <section id="cards" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="05. الكروت وتأثيرات الإضاءة (Cards & Glow)"
                subtitle="مكون x-mobile.ui.card بمتغيراته الخمسة ورؤوس الأقسام"
                icon="dashboard"
            />

            <div class="space-y-3">
                <!-- Default Card with Header & Footer -->
                <x-mobile.ui.card 
                    variant="default"
                    title="كرت قياسي برأس مخصص"
                    subtitle="يدعم العناوين الفرعية والأيقونات"
                    icon="info"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">محتوى الكارت الرئيسي</span>
                            <span class="text-[10px] text-clinic-muted">خلفية مع حدود ناعمة وظلال خفيفة</span>
                        </div>
                        <span class="material-symbols-outlined text-clinic-primary text-[20px]">arrow_back</span>
                    </div>

                    <x-slot:footer>
                        <span class="text-[10px] text-clinic-muted font-medium">آخر تحديث: منذ ساعة</span>
                        <x-mobile.ui.button variant="ghost" size="sm">تفاصيل</x-mobile.ui.button>
                    </x-slot:footer>
                </x-mobile.ui.card>

                <!-- Elevated Card -->
                <x-mobile.ui.card variant="elevated" interactive>
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">كرت مرتفع تفاعلي (Elevated + Hover)</span>
                            <span class="text-[10px] text-clinic-muted">ظلال مميزة مع تفاعل عند اللمس</span>
                        </div>
                        <x-mobile.ui.star-rating rating="4.9" reviewsCount="340" />
                    </div>
                </x-mobile.ui.card>

                <!-- Glow Primary -->
                <x-mobile.ui.card variant="glow-primary">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-black text-clinic-text block">كرت التوهج الأساسي (Clinic Glow Primary)</span>
                            <span class="text-[10px] text-clinic-muted block">تدرج خفيف للأزرق الملكي لتمييز الخدمات البارزة</span>
                        </div>
                    </div>
                </x-mobile.ui.card>

                <!-- Glow Accent -->
                <x-mobile.ui.card variant="glow-accent">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-black text-clinic-text block">كرت توهج التيل (Clinic Glow Accent)</span>
                            <span class="text-[10px] text-clinic-muted block">تدرج هادئ للون التيل الطبي</span>
                        </div>
                    </div>
                </x-mobile.ui.card>

                <!-- Patient Gradient -->
                <x-mobile.ui.card variant="patient-gradient">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-white block">كرت تدرج المريض (Patient Gradient)</span>
                            <span class="text-[10px] text-white/85">تدرج بطاقة المريض الشامل للإعلانات الهامة</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-bold">VIP</span>
                    </div>
                </x-mobile.ui.card>
            </div>
        </section>

        <!-- 🔹 06. Live Clinical Components -->
        <section id="clinical" class="space-y-3 scroll-mt-24">
            <x-mobile.ui.section-header
                title="06. المكونات السريرية الجاهزة (Clinical Components)"
                subtitle="مكونات معتمدة ومنفذة في الشاشات الرئيسية"
                icon="health_and_safety"
            />

            <!-- Upcoming Appointment Spotlight -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-clinic-text block px-1">بطاقة الموعد القادم:</span>
                <x-mobile.home.upcoming-appointment />
            </div>

            <!-- Daily Medical Tip Card -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-clinic-text block px-1">نصيحة اليوم الطبية:</span>
                <x-mobile.home.daily-tip />
            </div>
        </section>

    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        function setupUiKitInteractions() {
            // Smooth scrolling within phone simulator viewport
            const viewport = document.getElementById('mobile-main-viewport');
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    const targetId = this.getAttribute('href').substring(1);
                    const targetEl = document.getElementById(targetId);
                    if (targetEl && viewport) {
                        e.preventDefault();
                        const targetPos = targetEl.offsetTop - viewport.offsetTop;
                        viewport.scrollTo({ top: targetPos, behavior: 'smooth' });
                    }
                });
            });

            // Copy code snippet helper
            document.querySelectorAll('.copy-code-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const pre = this.closest('div');
                    const code = pre ? pre.querySelector('code') : null;
                    if (!code) return;

                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(code.textContent.trim()).then(() => {
                            const orig = btn.textContent;
                            btn.textContent = 'تم! ✓';
                            btn.classList.add('text-emerald-400');
                            setTimeout(() => {
                                btn.textContent = orig;
                                btn.classList.remove('text-emerald-400');
                            }, 1500);
                        });
                    }
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setupUiKitInteractions);
        } else {
            setupUiKitInteractions();
        }
    </script>
    @endpush
</x-mobile.layout>
