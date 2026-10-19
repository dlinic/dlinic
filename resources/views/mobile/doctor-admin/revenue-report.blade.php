<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تقرير الإيرادات - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/payments" title="تقرير الإيرادات" subtitle="{{ $data['period'] }}" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            {{-- إجمالي الإيراد الشهري --}}
            <div class="bg-clinic-primary text-white rounded-3xl p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] text-white/80 font-bold">إجمالي الإيرادات — {{ $data['period'] }}</span>
                    <span class="material-symbols-outlined text-[20px] text-white/60">bar_chart</span>
                </div>
                <span class="text-2xl font-black font-mono block">{{ $data['totals']['revenue'] }}</span>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/20 text-[10px]">
                    <span>مدفوع: <strong class="font-mono">{{ $data['totals']['paid'] }}</strong></span>
                    <span>قيد الانتظار: <strong class="font-mono">{{ $data['totals']['pending'] }}</strong></span>
                    <span>مسترد: <strong class="font-mono">{{ $data['totals']['refunded'] }}</strong></span>
                    <span>فشل: <strong class="font-mono">{{ $data['totals']['failed'] }}</strong></span>
                </div>
                <div class="text-[9px] text-white/70 pt-1">
                    إجمالي المواعيد المدفوعة: <strong class="font-mono">{{ $data['totals']['appointments'] }} موعد</strong>
                </div>
            </div>

            {{-- إيرادات حسب الخدمة --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h5 class="text-xs font-black text-clinic-text">الإيرادات حسب نوع الخدمة</h5>
                <div class="space-y-2">
                    @foreach ($data['by_service'] as $row)
                        <div class="flex items-center justify-between text-[11px] py-1.5 border-b border-clinic-border/40 last:border-0">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ $row['service'] }}</span>
                                <span class="text-[9px] text-clinic-muted">{{ $row['count'] }} موعد</span>
                            </div>
                            <span class="font-mono font-black text-clinic-text">{{ $row['revenue'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- إيرادات حسب الفرع --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h5 class="text-xs font-black text-clinic-text">الإيرادات حسب الفرع</h5>
                <div class="space-y-3">
                    @foreach ($data['by_branch'] as $b)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-clinic-text">{{ $b['branch'] }}</span>
                                <span class="font-mono font-black text-clinic-text">{{ $b['revenue'] }}</span>
                            </div>
                            {{-- شريط النسبة --}}
                            <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                                <div class="bg-clinic-primary h-1.5 rounded-full transition-all" style="width: {{ $b['pct'] }}%"></div>
                            </div>
                            <span class="text-[9px] text-clinic-muted">{{ $b['pct'] }}% من الإجمالي</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- رابط العودة لقائمة المدفوعات --}}
            <a href="{{ route('mobile.doctor-admin.payments') }}"
               class="bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 flex items-center justify-between transition-colors hover:bg-clinic-primary/10">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">receipt_long</span>
                    <span class="text-xs font-black text-clinic-text">عرض تفاصيل كل عملية دفع</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
            </a>
        </div>
    </div>
</x-mobile.layout>
