<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>مواعيد العمل والفروع | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="مواعيد العمل والفروع" subtitle="إدارة أيام وساعات الكشف وفترات الانتظار" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Branch Tabs Switcher -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-2 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            @foreach ($data['branches'] as $idx => $b)
                <button type="button" data-branch-index="{{ $idx }}" class="branch-tab-btn flex-1 text-xs font-black py-2.5 px-3 rounded-2xl whitespace-nowrap transition-all cursor-pointer {{ $idx === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60' }}">
                    {{ $b['name'] }}
                </button>
            @endforeach
        </div>

        <!-- 🔹 Main Schedules Content -->
        <div class="p-4 space-y-4 pb-32 text-right">

            @foreach ($data['branches'] as $idx => $currentBranch)
                <div class="branch-panel space-y-4 {{ $idx === 0 ? '' : 'hidden' }}" id="branch-panel-{{ $idx }}">
                    <!-- كارت ملخص الفرع -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">{{ $currentBranch['name'] }}</h4>
                                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $currentBranch['address'] }}</p>
                            </div>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                مفتوح للعمل
                            </span>
                        </div>

                        <div class="pt-2 border-t border-clinic-border/60 grid grid-cols-2 gap-2 text-[10px]">
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/40">
                                <span class="text-clinic-muted block">مدة الكشف الافتراضية:</span>
                                <strong class="text-clinic-text font-black text-[11px]">{{ $currentBranch['slot_duration'] }}</strong>
                            </div>
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/40">
                                <span class="text-clinic-muted block">الحد الأقصى للكشوفات:</span>
                                <strong class="text-clinic-text font-black text-[11px] font-mono">{{ $currentBranch['slots_per_day'] }} كشف / جلسة</strong>
                            </div>
                        </div>
                    </div>

                    <!-- جدول أيام الأسبوع التفصيلي -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between px-1">
                            <h5 class="text-xs font-black text-clinic-text">جدول مواعيد الأسبوع</h5>
                            <span class="text-[9px] text-clinic-muted font-bold">تفعيل أو إغلاق الأيام</span>
                        </div>

                        <div class="space-y-2">
                            @foreach ($currentBranch['working_days'] as $day)
                                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-2.5 h-2.5 rounded-full {{ $day['is_open'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <div>
                                            <h6 class="text-xs font-black {{ $day['is_open'] ? 'text-clinic-text' : 'text-clinic-muted' }}">{{ $day['day'] }}</h6>
                                            @if($day['is_open'])
                                                <span class="text-[10px] text-clinic-primary font-mono font-bold block">{{ $day['from'] }} - {{ $day['to'] }}</span>
                                            @else
                                                <span class="text-[10px] text-clinic-muted font-medium block">عطلة العيادة</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        @if($day['is_open'])
                                            <span class="text-[9px] font-mono font-bold px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60">
                                                {{ $day['slots'] }} كشف
                                            </span>
                                        @endif

                                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                            <input type="checkbox" {{ $day['is_open'] ? 'checked' : '' }} class="sr-only peer" />
                                            <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- إعدادات التوقف المؤقت وإجازات الطوارئ -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-amber-500">beach_access</span>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">إجازة طارئة / إيقاف مؤقت للحجز</h5>
                            <span class="text-[9px] text-clinic-muted font-bold block">إيقاف استقبال حجوزات جديدة مؤقتاً</span>
                        </div>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" class="sr-only peer" />
                        <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                    </label>
                </div>
            </div>

            <!-- زر الحفظ والتطبيق -->
            <div class="pt-2">
                <button type="button" onclick="window.showToast('تم حفظ وتحديث جدول مواعيد العمل بنجاح 📅', 'success')" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>حفظ وتطبيق مواعيد العمل</span>
                </button>
            </div>

        </div>
    </div>

    <script>
        (function () {
            function initBranchTabs() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabButtons = root.querySelectorAll('.branch-tab-btn');
                const panels = root.querySelectorAll('.branch-panel');

                if (!tabButtons || tabButtons.length === 0) return;

                tabButtons.forEach(btn => {
                    btn.onclick = function () {
                        const idx = this.getAttribute('data-branch-index');
                        tabButtons.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');

                        panels.forEach(p => p.classList.add('hidden'));
                        const targetPanel = root.querySelector('#branch-panel-' + idx);
                        if (targetPanel) targetPanel.classList.remove('hidden');
                    };
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initBranchTabs);
            } else {
                initBranchTabs();
            }
            document.addEventListener('mobile:navigated', initBranchTabs);
        })();
    </script>
</x-mobile.layout>