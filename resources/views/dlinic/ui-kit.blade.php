<x-dlinic.layout title="Dlinic UI Kit - مكتبة المكونات الموحدة" activeTab="ui-kit">

    <!-- Top Sticky Header -->
    <div class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-100 px-4 py-3.5 flex items-center justify-between transition-colors">
        <div class="flex items-center gap-2.5">
            <a href="/dlinic/home" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
            <div>
                <h1 class="text-sm font-black text-[#12233F] leading-tight">مكتبة المكونات الموحدة</h1>
                <p class="text-[10px] text-[#64748B] font-medium">Dlinic Design System v1.0 • Core UI Kit</p>
            </div>
        </div>

        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#0875D1] text-[10px] font-bold border border-blue-100">
            UI Kit Live
        </span>
    </div>

    <!-- Quick Navigation Pills -->
    <div class="bg-white px-4 py-2 border-b border-slate-100 flex items-center gap-1.5 overflow-x-auto hide-scrollbar sticky top-[57px] z-20">
        <a href="#tokens" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">الألوان والرموز</a>
        <a href="#buttons" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">الأزرار</a>
        <a href="#badges" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">الشارات</a>
        <a href="#inputs" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">المدخلات</a>
        <a href="#cards" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">الكروت</a>
        <a href="#clinical" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#0875D1] text-slate-600 text-[11px] font-bold whitespace-nowrap transition-colors">المكونات الطبية</a>
    </div>

    <div class="p-4 space-y-6 pb-20">

        <!-- 01. Design Tokens & Colors -->
        <section id="tokens" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="01. رموز التصميم وباليتة الألوان"
                subtitle="الألوان المعتمدة من وثيقة Dlinic Design System v1.0"
                icon="palette"
            />

            <x-dlinic.ui.card padding="md" variant="default" class="space-y-4">
                <div>
                    <span class="text-xs font-bold text-slate-800 block mb-2">أزرق ديلينيك الأساسي (Primary Blue)</span>
                    <div class="grid grid-cols-4 gap-2 text-center">
                        <div class="p-2 rounded-xl bg-[#062B63] text-white">
                            <span class="text-[10px] font-bold block">900</span>
                            <span class="text-[8px] opacity-75 font-mono">#062B63</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#0759A8] text-white">
                            <span class="text-[10px] font-bold block">700</span>
                            <span class="text-[8px] opacity-75 font-mono">#0759A8</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#0875D1] text-white shadow-sm">
                            <span class="text-[10px] font-bold block">600 Base</span>
                            <span class="text-[8px] opacity-75 font-mono">#0875D1</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#DCEFFF] text-[#0759A8] border border-[#0875D1]/20">
                            <span class="text-[10px] font-bold block">100 Soft</span>
                            <span class="text-[8px] opacity-75 font-mono">#DCEFFF</span>
                        </div>
                    </div>
                </div>

                <div>
                    <span class="text-xs font-bold text-slate-800 block mb-2">الأخضر المزرق الثانوي (Teal Accent)</span>
                    <div class="grid grid-cols-4 gap-2 text-center">
                        <div class="p-2 rounded-xl bg-[#008A96] text-white">
                            <span class="text-[10px] font-bold block">700</span>
                            <span class="text-[8px] opacity-75 font-mono">#008A96</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#00A6B5] text-white">
                            <span class="text-[10px] font-bold block">600 Base</span>
                            <span class="text-[8px] opacity-75 font-mono">#00A6B5</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#12C2C9] text-white">
                            <span class="text-[10px] font-bold block">500</span>
                            <span class="text-[8px] opacity-75 font-mono">#12C2C9</span>
                        </div>
                        <div class="p-2 rounded-xl bg-[#DDF8F8] text-[#008A96] border border-[#12C2C9]/30">
                            <span class="text-[10px] font-bold block">100 Soft</span>
                            <span class="text-[8px] opacity-75 font-mono">#DDF8F8</span>
                        </div>
                    </div>
                </div>

                <div>
                    <span class="text-xs font-bold text-slate-800 block mb-2">مقاسات الحواف الدائرية (Border Radii)</span>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="p-2.5 rounded-[24px] border border-slate-200 bg-slate-50">
                            <span class="text-xs font-bold block text-slate-800">24px</span>
                            <span class="text-[9px] text-slate-500">الكروت الرئيسية</span>
                        </div>
                        <div class="p-2.5 rounded-[16px] border border-slate-200 bg-slate-50">
                            <span class="text-xs font-bold block text-slate-800">16px</span>
                            <span class="text-[9px] text-slate-500">الأزرار والمدخلات</span>
                        </div>
                        <div class="p-2.5 rounded-full border border-slate-200 bg-slate-50">
                            <span class="text-xs font-bold block text-slate-800">999px</span>
                            <span class="text-[9px] text-slate-500">الشارات والكبسولات</span>
                        </div>
                    </div>
                </div>
            </x-dlinic.ui.card>
        </section>

        <!-- 02. Action Buttons -->
        <section id="buttons" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="02. أزرار الإجراءات (Buttons)"
                subtitle="مكون x-dlinic.ui.button بجميع متغيراته"
                icon="smart_button"
            />

            <x-dlinic.ui.card padding="md" variant="default" class="space-y-3">
                <div class="space-y-2">
                    <x-dlinic.ui.button variant="primary" fullWidth icon="calendar_add_on">
                        حجز موعد جديد (Primary Blue)
                    </x-dlinic.ui.button>

                    <x-dlinic.ui.button variant="teal" fullWidth icon="videocam">
                        استشارة فيديو فورية (Teal Accent)
                    </x-dlinic.ui.button>

                    <div class="grid grid-cols-2 gap-2">
                        <x-dlinic.ui.button variant="secondary" icon="chat">
                            محادثة العيادة
                        </x-dlinic.ui.button>

                        <x-dlinic.ui.button variant="outline" icon="share">
                            مشاركة البروفايل
                        </x-dlinic.ui.button>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <x-dlinic.ui.button variant="ghost" size="sm" icon="help">
                            المساعدة
                        </x-dlinic.ui.button>

                        <x-dlinic.ui.button variant="danger" size="sm" icon="cancel">
                            إلغاء الموعد
                        </x-dlinic.ui.button>

                        <x-dlinic.ui.button variant="primary" size="icon" icon="bookmark" />
                    </div>
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-dlinic.ui.button variant="primary" icon="calendar_add_on"&amp;gt;حجز موعد&amp;lt;/x-dlinic.ui.button&amp;gt;</code>
                </div>
            </x-dlinic.ui.card>
        </section>

        <!-- 03. Badges & Pills -->
        <section id="badges" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="03. الشارات وحبوب الحالات (Badges)"
                subtitle="مكون x-dlinic.ui.badge للحالات والتنبيهات الطبية"
                icon="verified"
            />

            <x-dlinic.ui.card padding="md" variant="default" class="space-y-3">
                <div class="flex flex-wrap gap-2 items-center">
                    <x-dlinic.ui.badge variant="primary" dot>
                        ملف طبي نشط
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="teal" icon="check_circle">
                        طبيب معتمد
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="success" dot>
                        متاح الآن
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="warning" icon="schedule">
                        قيد الانتظار
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="error" icon="error">
                        ملغي
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="neutral">
                        عيادة النزهة
                    </x-dlinic.ui.badge>

                    <x-dlinic.ui.badge variant="outline" icon="local_offer">
                        خصم 20%
                    </x-dlinic.ui.badge>
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-dlinic.ui.badge variant="teal" icon="check_circle"&amp;gt;طبيب معتمد&amp;lt;/x-dlinic.ui.badge&amp;gt;</code>
                </div>
            </x-dlinic.ui.card>
        </section>

        <!-- 04. Inputs & Search -->
        <section id="inputs" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="04. حقول البحث والإدخال (Inputs)"
                subtitle="مكون x-dlinic.ui.input بنمط Dlinic المعتمد"
                icon="search"
            />

            <x-dlinic.ui.card padding="md" variant="default" class="space-y-3">
                <div class="space-y-2.5">
                    <div>
                        <label class="text-[11px] font-bold text-slate-700 block mb-1">شريط البحث الطبي</label>
                        <x-dlinic.ui.input
                            type="search"
                            icon="search"
                            placeholder="ابحث عن كشف، طبيب، أو تخصص..."
                        />
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-slate-700 block mb-1">حقل إدخال مع أيقونة منتهية</label>
                        <x-dlinic.ui.input
                            type="text"
                            icon="stethoscope"
                            iconPosition="end"
                            placeholder="اكتب الأعراض المرضية..."
                        />
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-slate-700 block mb-1">حقل رقم الملف الطبي (حجم صغير)</label>
                        <x-dlinic.ui.input
                            type="text"
                            size="sm"
                            value="#8472"
                            readonly
                            icon="badge"
                        />
                    </div>
                </div>

                <div class="p-2.5 bg-slate-900 rounded-xl text-slate-200 text-[10px] font-mono dir-ltr text-left relative">
                    <button type="button" class="copy-code-btn absolute top-2 right-2 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px]">نسخ</button>
                    <code>&amp;lt;x-dlinic.ui.input type="search" icon="search" placeholder="ابحث..." /&gt;</code>
                </div>
            </x-dlinic.ui.card>
        </section>

        <!-- 05. Cards & Surfaces -->
        <section id="cards" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="05. الكروت والأسطح (Cards)"
                subtitle="مكون x-dlinic.ui.card بمتغيراته الأربعة"
                icon="dashboard"
            />

            <div class="space-y-3">
                <!-- Default Card -->
                <x-dlinic.ui.card variant="default">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-[#12233F] block">كرت قياسي (Default Card)</span>
                            <span class="text-[10px] text-[#64748B]">سطح أبيض مع حدود ناعمة وظلال خفيفة</span>
                        </div>
                        <span class="material-symbols-outlined text-[#0875D1]">arrow_forward</span>
                    </div>
                </x-dlinic.ui.card>

                <!-- Elevated Card -->
                <x-dlinic.ui.card variant="elevated" interactive>
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-[#12233F] block">كرت مرتفع تفاعلي (Elevated + Hover)</span>
                            <span class="text-[10px] text-[#64748B]">ظلال طبية مميزة مع تفاعل عند اللمس</span>
                        </div>
                        <x-dlinic.ui.star-rating rating="4.9" reviewsCount="340" />
                    </div>
                </x-dlinic.ui.card>

                <!-- Subtle Card -->
                <x-dlinic.ui.card variant="subtle">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-[#0875D1] text-[20px]">info</span>
                        <div>
                            <span class="text-xs font-black text-[#12233F] block">كرت خلفية هادئة (Subtle Card)</span>
                            <span class="text-[10px] text-[#64748B]">يستخدم لصناديق المعلومات والملاحظات الطبية</span>
                        </div>
                    </div>
                </x-dlinic.ui.card>

                <!-- Gradient Card -->
                <x-dlinic.ui.card variant="gradient">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-black text-white block">كرت التدرج اللوني (Gradient Card)</span>
                            <span class="text-[10px] text-white/80">خاص بإعلانات الاستشارات والنداءات الأساسية</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-xl bg-white/20 backdrop-blur-sm text-white text-[10px] font-bold">24/7</span>
                    </div>
                </x-dlinic.ui.card>
            </div>
        </section>

        <!-- 06. Live Clinical Components -->
        <section id="clinical" class="space-y-3 scroll-mt-28">
            <x-dlinic.ui.section-header
                title="06. المكونات السريرية الجاهزة (Clinical Components)"
                subtitle="مكونات معتمدة ومنفذة في الشاشات الرئيسية"
                icon="health_and_safety"
            />

            <!-- Upcoming Appointment Card -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-slate-700 block px-1">بطاقة الموعد القادم:</span>
                <x-dlinic.home.upcoming-appointment />
            </div>

            <!-- Consultation Banner -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-slate-700 block px-1">بانر الاستشارة الفورية:</span>
                <x-dlinic.home.consultation-banner />
            </div>

            <!-- Daily Tip -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-slate-700 block px-1">نصيحة اليوم الطبية:</span>
                <x-dlinic.home.daily-tip />
            </div>
        </section>

    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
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
        });
    </script>
    @endpush

</x-dlinic.layout>
