<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>إدارة طاقم العمل والمساعدين | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="طاقم عمل العيادة" subtitle="إدارة السكرتارية والتمريض والصلاحيات" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Filter Pills Bar -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right" id="staff-role-tabs">
            @foreach ($data['roles'] as $idx => $r)
                @php
                    $roleSlug = 'all';
                    if (str_contains($r, 'سكرتارية')) $roleSlug = 'reception';
                    elseif (str_contains($r, 'تمريض')) $roleSlug = 'nursing';
                    elseif (str_contains($r, 'مقيم')) $roleSlug = 'resident';
                @endphp
                <button type="button" data-filter="{{ $roleSlug }}" class="staff-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer {{ $idx === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60' }}">
                    {{ $r }}
                </button>
            @endforeach
        </div>

        <!-- 🔹 Staff Cards List -->
        <div class="p-4 space-y-3.5 pb-32 text-right">

            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span id="staff-visible-summary">إجمالي الطاقم: <strong>{{ count($data['staff']) }}</strong> أفراد</span>
                <span class="text-emerald-600 dark:text-emerald-400">2 متواجدون الآن بالعيادة</span>
            </div>

            <div class="space-y-3" id="staff-cards-container">
                @foreach ($data['staff'] as $member)
                    <div class="staff-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-role="{{ $member['category'] ?? 'all' }}">
                        <!-- رأس كارت الموظف -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shrink-0" />
                                    @if($member['is_online'])
                                        <span class="w-3 h-3 rounded-full bg-emerald-500 border-2 border-white dark:border-slate-900 absolute -top-1 -right-1"></span>
                                    @endif
                                </div>
                                <div class="space-y-0.5">
                                    <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $member['name'] }}</h4>
                                    <span class="text-[10px] text-clinic-primary font-bold block">{{ $member['role'] }}</span>
                                    <span class="text-[9px] text-clinic-muted font-mono block">{{ $member['phone'] }}</span>
                                </div>
                            </div>

                            <span class="text-[9px] font-bold px-2.5 py-1 rounded-full {{ $member['is_online'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-slate-500/10 text-slate-500 border border-slate-500/20' }} shrink-0">
                                {{ $member['status'] }}
                            </span>
                        </div>

                        <!-- مواعيد الوردية والصلاحيات -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-2 text-[10px]">
                            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                                <span>فترة العمل: <strong class="font-normal font-mono">{{ $member['shift'] }}</strong></span>
                            </div>

                            <div class="space-y-1">
                                <span class="text-[9px] font-black text-clinic-muted block">الصلاحيات الممنوحة:</span>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($member['permissions'] as $perm)
                                        <span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text">
                                            {{ $perm }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- أزرار الإجراءات السريعة -->
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                            <button type="button" class="text-clinic-primary font-bold hover:underline flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">manage_accounts</span>
                                <span>تعديل الصلاحيات</span>
                            </button>

                            <div class="flex items-center gap-2">
                                <a href="tel:{{ $member['phone'] }}" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-text hover:text-emerald-600 flex items-center justify-center transition-colors">
                                    <span class="material-symbols-outlined text-[14px]">call</span>
                                </a>
                                <a href="https://wa.me/2{{ $member['phone'] }}" target="_blank" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-text hover:text-emerald-600 flex items-center justify-center transition-colors">
                                    <span class="material-symbols-outlined text-[14px]">chat</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="no-staff-found" class="hidden text-center py-10 space-y-2.5 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">group_off</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">لا يوجد موظفون في هذا القسم</h4>
                <p class="text-[10px] text-clinic-muted">اضغط على زر إضافة فرد جديد أو اختر "الكل" لعرض كامل الطاقم.</p>
                <button type="button" onclick="resetStaffFilter()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                    عرض جميع الطاقم
                </button>
            </div>

            <!-- زر إضافة موظف جديد -->
            <div class="pt-2">
                <button type="button" onclick="openAddStaffModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>إضافة فرد جديد لطاقم العيادة</span>
                </button>
            </div>

        </div>

        <!-- 🔹 مودال إضافة موظف جديد -->
        <div id="add-staff-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="add-staff-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[85vh] overflow-y-auto text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">person_add</span>
                        <h3 class="text-xs font-black text-clinic-text">إضافة فرد لطاقم العيادة</h3>
                    </div>
                    <button type="button" onclick="closeAddStaffModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الاسم الكامل</label>
                        <input type="text" placeholder="مثال: أ/ روان إبراهيم" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">الدور الوظيفي</label>
                            <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option>سكرتارية واستقبال</option>
                                <option>تمريض ورعاية رضع</option>
                                <option>طبيب مقيم مساعد</option>
                                <option>إدارة مالية ومخازن</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">رقم الهاتف</label>
                            <input type="tel" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">فترات وساعات العمل</label>
                        <input type="text" placeholder="مثال: 04:00 م - 10:00 م (السبت، الإثنين)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="closeAddStaffModal()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98">
                        حفظ وإرسال دعوة الانضمام
                    </button>
                    <button type="button" onclick="closeAddStaffModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            function initStaff() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.staff-tab-btn');
                const cards = root.querySelectorAll('.staff-card-item');
                const noFound = root.querySelector('#no-staff-found');
                const summaryText = root.querySelector('#staff-visible-summary');

                if (!tabs || tabs.length === 0) return;

                tabs.forEach(tab => {
                    tab.onclick = function () {
                        tabs.forEach(t => {
                            t.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            t.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        const filter = this.getAttribute('data-filter');
                        let visibleCount = 0;

                        cards.forEach(card => {
                            const role = card.getAttribute('data-role');
                            if (filter === 'all' || role === filter) {
                                card.classList.remove('hidden');
                                visibleCount++;
                            } else {
                                card.classList.add('hidden');
                            }
                        });

                        if (summaryText) {
                            summaryText.innerHTML = 'عرض <strong>' + visibleCount + '</strong> أفراد من الطاقم';
                        }

                        if (noFound) {
                            if (visibleCount === 0) {
                                noFound.classList.remove('hidden');
                            } else {
                                noFound.classList.add('hidden');
                            }
                        }
                    };
                });

                window.resetStaffFilter = function () {
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStaff);
            } else {
                initStaff();
            }
            document.addEventListener('mobile:navigated', initStaff);
        })();

        window.openAddStaffModal = function () {
            const modal = document.getElementById('add-staff-modal');
            const card = document.getElementById('add-staff-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);
        };

        window.closeAddStaffModal = function () {
            const modal = document.getElementById('add-staff-modal');
            const card = document.getElementById('add-staff-card');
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
