<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تقرير الإيرادات | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/payments" :title="__('تقرير الإيرادات')" :subtitle="$data['period']" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-start">

            {{-- فلاتر التقرير: الفترة والفرع --}}
            <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <form method="GET" action="{{ route('mobile.doctor-admin.revenue-report') }}" id="revenueFilterForm" class="space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-muted block">{{ __('الفترة الزمنية') }}</label>
                            <select name="period" data-on-change="document.getElementById('revenueFilterForm').submit()"
                                    class="w-full text-xs font-bold bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-xl px-2.5 py-2 focus:outline-none focus:border-clinic-primary">
                                <option value="this_month" {{ ($data['selected_period'] ?? '') === 'this_month' ? 'selected' : '' }}>{{ __('الشهر الحالي') }}</option>
                                <option value="last_month" {{ ($data['selected_period'] ?? '') === 'last_month' ? 'selected' : '' }}>{{ __('الشهر السابق') }}</option>
                                <option value="today" {{ ($data['selected_period'] ?? '') === 'today' ? 'selected' : '' }}>{{ __('اليوم') }}</option>
                                <option value="this_week" {{ ($data['selected_period'] ?? '') === 'this_week' ? 'selected' : '' }}>{{ __('الأسبوع الحالي') }}</option>
                                <option value="this_year" {{ ($data['selected_period'] ?? '') === 'this_year' ? 'selected' : '' }}>{{ __('العام الحالي') }}</option>
                                <option value="all" {{ ($data['selected_period'] ?? '') === 'all' ? 'selected' : '' }}>{{ __('كل الفترات') }}</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-muted block">{{ __('الفرع') }}</label>
                            <select name="branch_id" data-on-change="document.getElementById('revenueFilterForm').submit()"
                                    class="w-full text-xs font-bold bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-xl px-2.5 py-2 focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('جميع الفروع') }}</option>
                                @if(!empty($data['branches_list']))
                                    @foreach($data['branches_list'] as $br)
                                        <option value="{{ $br['id'] }}" {{ (string)($data['selected_branch_id'] ?? '') === (string)$br['id'] ? 'selected' : '' }}>
                                            {{ $br['name'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            <!-- كارت ملخص الإيرادات والخزينة (Mesh Gradient Identical to Section 2) -->
            <div class="mesh-gradient text-white rounded-3xl p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                <div class="relative z-10 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>{{ __('إجمالي الإيرادات —') }} {{ $data['period'] }}</span>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-white/70">query_stats</span>
                    </div>
                    <span class="text-3xl font-black font-mono block tracking-tight">{{ $data['totals']['revenue'] }}</span>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/20 text-[10px]">
                        <span>{{ __('مدفوع:') }} <strong class="font-mono text-emerald-300">{{ $data['totals']['paid'] }}</strong></span>
                        <span>{{ __('قيد الانتظار:') }} <strong class="font-mono text-amber-300">{{ $data['totals']['pending'] }}</strong></span>
                        <span>{{ __('مسترد:') }} <strong class="font-mono text-sky-200">{{ $data['totals']['refunded'] }}</strong></span>
                        <span>{{ __('فشل:') }} <strong class="font-mono text-rose-300">{{ $data['totals']['failed'] }}</strong></span>
                    </div>
                    <div class="text-[9.5px] text-white/80 pt-1 border-t border-white/15 flex items-center justify-between">
                        <span>{{ __('إجمالي المواعيد المحصلة:') }}</span>
                        <strong class="font-mono text-white text-[11px]">{{ $data['totals']['appointments'] }} {{ __('موعد') }}</strong>
                    </div>
                </div>
            </div>

            {{-- إيرادات حسب الخدمة --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h5 class="text-xs font-black text-clinic-text">{{ __('الإيرادات حسب نوع الخدمة') }}</h5>
                <div class="space-y-2">
                    @forelse ($data['by_service'] as $row)
                        <div class="flex items-center justify-between text-[11px] py-1.5 border-b border-clinic-border/40 last:border-0">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ $row['service'] }}</span>
                                <span class="text-[9px] text-clinic-muted">{{ $row['count'] }} {{ __('موعد') }}</span>
                            </div>
                            <span class="font-mono font-black text-clinic-text">{{ $row['revenue'] }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-clinic-muted text-xs">
                            <span class="material-symbols-outlined text-xl block mb-1 opacity-40">medical_services</span>
                            {{ __('لا توجد إيرادات مسجلة للخدمات في هذه الفترة') }}
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- إيرادات حسب الفرع --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h5 class="text-xs font-black text-clinic-text">{{ __('الإيرادات حسب الفرع') }}</h5>
                <div class="space-y-3">
                    @forelse ($data['by_branch'] as $b)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-clinic-text">{{ $b['branch'] }}</span>
                                <span class="font-mono font-black text-clinic-text">{{ $b['revenue'] }}</span>
                            </div>
                            {{-- شريط النسبة --}}
                            <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                                <div class="bg-clinic-primary h-1.5 rounded-full transition-all" style="width: {{ $b['pct'] }}%"></div>
                            </div>
                            <span class="text-[9px] text-clinic-muted">{{ $b['pct'] }}{{ __('% من الإجمالي') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-clinic-muted text-xs">
                            <span class="material-symbols-outlined text-xl block mb-1 opacity-40">apartment</span>
                            {{ __('لا توجد إيرادات مسجلة للفروع في هذه الفترة') }}
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- رابط العودة لقائمة المدفوعات --}}
            <a href="{{ route('mobile.doctor-admin.payments') }}"
               class="bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 flex items-center justify-between transition-colors hover:bg-clinic-primary/10">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">receipt_long</span>
                    <span class="text-xs font-black text-clinic-text">{{ __('عرض تفاصيل كل عملية دفع') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
            </a>
        </div>
    </div>
</x-mobile.layout>
