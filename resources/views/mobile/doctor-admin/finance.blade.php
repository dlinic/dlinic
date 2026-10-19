<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تقرير المالية والأرباح - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="التقارير المالية والأرباح" subtitle="تحليل الإيرادات والمصروفات" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <!-- كارت صافي الأرباح -->
            <div class="bg-clinic-primary text-white rounded-3xl p-5 shadow-xs space-y-2">
                <span class="text-[10px] text-white/80 font-bold block">صافي أرباح الشهر الحالي</span>
                <span class="text-2xl font-black font-mono block">{{ $data['net_profit'] }}</span>
                <div class="pt-2 border-t border-white/20 flex items-center justify-between text-[10px]">
                    <span>إجمالي الإيرادات: <strong class="font-mono">{{ $data['monthly_revenue'] }}</strong></span>
                    <span>المصروفات: <strong class="font-mono">{{ $data['expenses'] }}</strong></span>
                </div>
            </div>

            <!-- تفاصيل الإيرادات -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 text-xs">
                <h5 class="font-black text-clinic-text">توزيع مصادر الدخل</h5>
                <div class="space-y-2 text-[11px]">
                    <div class="flex justify-between text-clinic-muted">
                        <span>إيرادات الكشوفات بالعيادة:</span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['consultations_revenue'] }}</span>
                    </div>
                    <div class="flex justify-between text-clinic-muted">
                        <span>إيرادات متجر المستلزمات الطبية:</span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['store_revenue'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
