<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تقرير المالية والأرباح | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('التقارير المالية والأرباح')" :subtitle="__('تحليل الإيرادات والمصروفات')" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-right">
            <!-- كارت صافي الأرباح (Mesh Gradient Identical to Section 2) -->
            <div class="mesh-gradient text-white rounded-3xl p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                <div class="relative z-10 space-y-2">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>{{ __('تقرير شهر أكتوبر 2026 • معتمد إلكترونياً') }}</span>
                    </div>
                    <span class="text-[10px] text-white/80 font-bold block">{{ __('صافي أرباح الشهر الحالي') }}</span>
                    <span class="text-3xl font-black font-mono block tracking-tight">{{ $data['net_profit'] }}</span>
                    <div class="pt-2 border-t border-white/20 flex items-center justify-between text-[10px]">
                        <span>{{ __('إجمالي الإيرادات:') }} <strong class="font-mono text-emerald-300">{{ $data['monthly_revenue'] }}</strong></span>
                        <span>{{ __('المصروفات:') }} <strong class="font-mono text-rose-300">{{ $data['expenses'] }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- تفاصيل الإيرادات -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 text-xs">
                <h5 class="font-black text-clinic-text">{{ __('توزيع مصادر الدخل') }}</h5>
                <div class="space-y-2 text-[11px]">
                    <div class="flex justify-between text-clinic-muted">
                        <span>{{ __('إيرادات الكشوفات بالعيادة:') }}</span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['consultations_revenue'] }}</span>
                    </div>
                    <div class="flex justify-between text-clinic-muted">
                        <span>{{ __('إيرادات متجر المستلزمات الطبية:') }}</span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['store_revenue'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
