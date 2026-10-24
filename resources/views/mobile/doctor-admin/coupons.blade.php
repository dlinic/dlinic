<x-mobile.layout :activeTab="'home'">
    <x-slot:title>كوبونات الخصم والعروض الترويجية | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="كوبونات الخصم والعروض" subtitle="إدارة أكواد الخصم والعروض الترويجية للحجوزات" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">

            <!-- ملخص إحصائي للكوبونات -->
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span class="text-xs font-mono font-black text-clinic-primary block">3</span>
                    <span class="text-[9px] text-clinic-muted font-bold">كوبونات نشطة</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span class="text-xs font-mono font-black text-emerald-600 dark:text-emerald-400 block">153</span>
                    <span class="text-[9px] text-clinic-muted font-bold">مرة استخدام</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span class="text-xs font-mono font-black text-sky-600 dark:text-sky-400 block">6,200</span>
                    <span class="text-[9px] text-clinic-muted font-bold">ج.م خصومات</span>
                </div>
            </div>

            <!-- بطاقات الكوبونات المتاحة -->
            <div class="space-y-3">
                @foreach ($data['coupons'] as $cpn)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all">
                        <div class="flex items-start justify-between">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl border border-clinic-primary/20 inline-block tracking-wider">
                                        {{ $cpn['code'] }}
                                    </span>
                                    <button type="button" onclick="navigator.clipboard.writeText('{{ $cpn['code'] }}'); window.showToast('تم نسخ كود الخصم: {{ $cpn['code'] }} 📋', 'success')" class="w-6 h-6 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors" title="نسخ الكود">
                                        <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                    </button>
                                </div>
                                <h5 class="text-xs font-black text-clinic-text pt-0.5">{{ $cpn['discount'] }}</h5>
                            </div>

                            <span class="text-[9px] font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                {{ $cpn['status'] }}
                            </span>
                        </div>

                        <!-- إحصائيات الكوبون وتاريخ الانتهاء -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 flex items-center justify-between text-[10px]">
                            <span class="text-clinic-muted">استخدم: <strong class="font-mono text-clinic-text">{{ $cpn['used'] }}</strong></span>
                            <span class="text-clinic-muted">ينتهي: <strong class="font-mono text-clinic-text">{{ $cpn['expires'] }}</strong></span>
                        </div>

                        <!-- أزرار الإجراءات والمشاركة -->
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                            <a href="https://wa.me/?text={{ urlencode('استخدم كود خصم عيادة د. سارة لطب الأطفال: ' . $cpn['code'] . ' للحصول على ' . $cpn['discount']) }}" target="_blank" class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 hover:underline">
                                <span class="material-symbols-outlined text-[15px]">share</span>
                                <span>مشاركة واتساب</span>
                            </a>

                            <div class="flex items-center gap-2">
                                <button type="button" class="text-rose-500 font-bold hover:underline">
                                    إيقاف مؤقت
                                </button>
                                <span>•</span>
                                <button type="button" class="text-clinic-text font-bold hover:underline">
                                    تعديل
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- زر إنشاء كوبون جديد -->
            <div class="pt-2">
                <button type="button" onclick="openAddCouponModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>إنشاء كود خصم ترويجي جديد</span>
                </button>
            </div>

        </div>

        <!-- 🔹 مودال إنشاء كوبون جديد -->
        <div id="add-coupon-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="add-coupon-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">redeem</span>
                        <h3 class="text-xs font-black text-clinic-text">إنشاء كود خصم جديد</h3>
                    </div>
                    <button type="button" onclick="closeAddCouponModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">كود الخصم (أحرف إنجليزية وأرقام)</label>
                        <input type="text" placeholder="مثال: KIDS2026" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left uppercase" dir="ltr" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">نوع الخصم</label>
                            <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option>مبلغ ثابت (ج.م)</option>
                                <option>نسبة مئوية (%)</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">قيمة الخصم</label>
                            <input type="number" placeholder="50" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">تاريخ انتهاء الصلاحية</label>
                        <input type="date" value="2026-12-31" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="closeAddCouponModal(); window.showToast('تم إنشاء وتفعيل كود الخصم الجديد بنجاح 🎟️', 'success')" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98">
                        تفعيل وإصدار الكوبون
                    </button>
                    <button type="button" onclick="closeAddCouponModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.openAddCouponModal = function () {
            const modal = document.getElementById('add-coupon-modal');
            const card = document.getElementById('add-coupon-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);
        };

        window.closeAddCouponModal = function () {
            const modal = document.getElementById('add-coupon-modal');
            const card = document.getElementById('add-coupon-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        };
    </script>
</x-mobile.layout>