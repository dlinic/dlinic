<x-mobile.layout :activeTab="'home'">
    <x-slot:title>سجل النشاط والأمان (Audit Logs) | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="سجل الأنشطة وتدقيق الأمان" subtitle="تتبع العمليات الحساسة وسجل الدخول للنظام" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Filter Chips -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer">
                الكل
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                دخول وأمان
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                إصدار روشتات
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                مدفوعات
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                تعديل مواعيد
            </button>
        </div>

        <!-- 🔹 Main Timeline Container -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right">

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
            <div class="space-y-2.5 relative border-r-2 border-clinic-border/60 mr-3 pr-4">
                @foreach ($data['logs'] as $log)
                    <div class="relative bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 hover:border-clinic-primary/40 transition-all">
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

            <!-- زر تصدير السجل -->
            <div class="pt-2">
                <button type="button" onclick="window.showToast('جاري إعداد وتصدير تقرير الأمان بصيغة PDF 📄', 'info')" class="w-full bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>تصدير السجل الأمني المعتمد (PDF)</span>
                </button>
            </div>

        </div>
    </div>
</x-mobile.layout>