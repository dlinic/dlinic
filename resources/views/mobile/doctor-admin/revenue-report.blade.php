<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>تقرير الإيرادات | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/payments" title="تقرير الإيرادات" subtitle="{{ $data['period'] }}" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-right">

            <!-- كارت ملخص الإيرادات والخزينة (Mesh Gradient Identical to Section 2) -->
            <div class="mesh-gradient text-white rounded-3xl p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                <div class="relative z-10 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>إجمالي الإيرادات — {{ $data['period'] }}</span>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-white/70">query_stats</span>
                    </div>
                    <span class="text-3xl font-black font-mono block tracking-tight">{{ $data['totals']['revenue'] }}</span>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/20 text-[10px]">
                        <span>مدفوع: <strong class="font-mono text-emerald-300">{{ $data['totals']['paid'] }}</strong></span>
                        <span>قيد الانتظار: <strong class="font-mono text-amber-300">{{ $data['totals']['pending'] }}</strong></span>
                        <span>مسترد: <strong class="font-mono text-sky-200">{{ $data['totals']['refunded'] }}</strong></span>
                        <span>فشل: <strong class="font-mono text-rose-300">{{ $data['totals']['failed'] }}</strong></span>
                    </div>
                    <div class="text-[9.5px] text-white/80 pt-1 border-t border-white/15 flex items-center justify-between">
                        <span>إجمالي المواعيد المحصلة:</span>
                        <strong class="font-mono text-white text-[11px]">{{ $data['totals']['appointments'] }} موعد</strong>
                    </div>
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
