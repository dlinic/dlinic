<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>سجل النشاط والأمان (Audit Logs) | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="سجل الأنشطة وتدقيق الأمان" subtitle="تتبع العمليات الحساسة وسجل الدخول للنظام" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Filter Chips Bar -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right" id="audit-filter-tabs">
            <button type="button" data-filter="all" class="audit-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer transition-all">
                الكل ({{ count($data['logs']) }})
            </button>
            <button type="button" data-filter="auth" class="audit-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                دخول وأمان
            </button>
            <button type="button" data-filter="rx" class="audit-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                إصدار روشتات
            </button>
            <button type="button" data-filter="payments" class="audit-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                مدفوعات
            </button>
            <button type="button" data-filter="appointments" class="audit-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                تعديل مواعيد
            </button>
        </div>

        <!-- 🔹 Main Timeline Container -->
        <div class="p-4 space-y-3.5 pb-32 text-right">

            <!-- شريط حالة الأمان الشاملة -->
            <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-3 flex items-center justify-between text-emerald-600 dark:text-emerald-400">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">verified_user</span>
                    <div>
                        <span class="text-xs font-black block">نظام أمان العيادة سليم 100%</span>
                        <span class="text-[9px] font-bold text-clinic-muted">تشفير 256-bit للبيانات الطبية وسجل دائم</span>
                    </div>
                </div>
                <span class="text-[9px] font-mono font-bold bg-white/60 dark:bg-slate-900/60 px-2.5 py-1 rounded-xl">
                    0 خروقات
                </span>
            </div>

            <!-- قائمة سجل العمليات بتصميم زمني (Timeline) -->
            <div class="space-y-2.5 relative border-r-2 border-clinic-border/60 mr-3 pr-4" id="audit-logs-container">
                @foreach ($data['logs'] as $log)
                    <div class="audit-log-item relative bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 hover:border-clinic-primary/40 transition-all text-right"
                         data-category="{{ $log['category'] ?? 'all' }}">
                        <!-- مؤشر زمني دائري على الخط -->
                        <span class="w-3 h-3 rounded-full bg-clinic-primary border-2 border-white dark:border-slate-900 absolute -right-[23px] top-4"></span>

                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[16px] text-clinic-primary">person</span>
                                <span class="text-xs font-black text-clinic-text">{{ $log['user'] }}</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted font-mono font-bold">{{ $log['time'] }}</span>
                        </div>

                        <p class="text-[11px] text-clinic-text font-medium leading-relaxed bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40">
                            {{ $log['action'] }}
                        </p>

                        <div class="flex items-center justify-between text-[9px] text-clinic-muted font-mono pt-0.5">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[12px]">router</span>
                                <span>IP: {{ $log['ip'] }}</span>
                            </span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold font-cairo">مصرح وموثق</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- حالة عدم وجود عمليات -->
            <div id="no-audit-logs" class="hidden text-center py-10 space-y-2.5 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6 mr-3">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">history_toggle_drop</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">لا توجد عمليات مسجلة في هذا القسم</h4>
                <p class="text-[10px] text-clinic-muted">لم يتم رصد أي نشاط بهذا التصنيف خلال الـ 24 ساعة الماضية.</p>
                <button type="button" onclick="resetAuditFilter()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                    عرض جميع العمليات
                </button>
            </div>

            <!-- زر تصدير السجل -->
            <div class="pt-2">
                <button type="button" onclick="window.showToast('جاري إعداد وتصدير تقرير الأمان بصيغة PDF 📄', 'info')" class="w-full bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>تصدير السجل الأمني المعتمد (PDF)</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        (function () {
            function initAuditLogs() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.audit-tab-btn');
                const items = root.querySelectorAll('.audit-log-item');
                const noFound = root.querySelector('#no-audit-logs');

                if (!tabs || tabs.length === 0) return;

                tabs.forEach(tab => {
                    tab.onclick = function () {
                        // Update active tab visual styling
                        tabs.forEach(t => {
                            t.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            t.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        const filter = this.getAttribute('data-filter');
                        let visibleCount = 0;

                        items.forEach(item => {
                            const cat = item.getAttribute('data-category');
                            if (filter === 'all' || cat === filter) {
                                item.classList.remove('hidden');
                                visibleCount++;
                            } else {
                                item.classList.add('hidden');
                            }
                        });

                        if (noFound) {
                            if (visibleCount === 0) {
                                noFound.classList.remove('hidden');
                            } else {
                                noFound.classList.add('hidden');
                            }
                        }
                    };
                });

                window.resetAuditFilter = function () {
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAuditLogs);
            } else {
                initAuditLogs();
            }
            document.addEventListener('mobile:navigated', initAuditLogs);
        })();
    </script>
</x-mobile.layout>
