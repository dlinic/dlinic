<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>مدفوعات المواعيد | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="مدفوعات المواعيد" subtitle="حالة عمليات السداد الإلكتروني (Moyasar / Paymob)" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-right">

            {{-- ملخص الحالات الأربع --}}
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($data['summary'] as $s)
                    @php
                        $colors = [
                            'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'amber'   => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                            'blue'    => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'red'     => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
                        ];
                        $cls = $colors[$s['color']] ?? $colors['emerald'];
                    @endphp
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold text-clinic-muted block">{{ $s['label'] }}</span>
                        <span class="text-base font-black font-mono text-clinic-text block">{{ $s['value'] }}</span>
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full border {{ $cls }} inline-block">{{ $s['unit'] }}</span>
                    </div>
                @endforeach
            </div>

            {{-- رابط تقرير الإيرادات التفصيلي --}}
            <a href="{{ route('mobile.doctor-admin.revenue-report') }}"
               class="bg-clinic-primary-soft border border-clinic-primary/20 rounded-2xl p-3 flex items-center justify-between transition-colors hover:bg-clinic-primary/15">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">analytics</span>
                    <span class="text-xs font-black text-clinic-primary">عرض تقرير الإيرادات التفصيلي</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">chevron_left</span>
            </a>

            {{-- قائمة المدفوعات --}}
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">آخر عمليات الدفع</h5>

                @forelse ($data['payments'] as $pay)
                    @php
                        $badge = match($pay['status']) {
                            'paid'     => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'pending'  => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                            'refunded' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'failed'   => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
                            default    => 'bg-clinic-bg-subtle text-clinic-muted border-clinic-border',
                        };
                    @endphp
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2">

                        {{-- رأس الكارت: رقم المرجع + حالة الدفع --}}
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <span class="text-[10px] font-mono font-black text-clinic-primary">{{ $pay['ref'] }}</span>
                            <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full border {{ $badge }}">
                                {{ $pay['status_ar'] }}
                            </span>
                        </div>

                        {{-- بيانات المريض والخدمة --}}
                        <div class="space-y-0.5">
                            <h5 class="text-xs font-black text-clinic-text">{{ $pay['patient'] }}</h5>
                            <p class="text-[10px] text-clinic-muted font-medium">{{ $pay['service'] }}</p>
                        </div>

                        {{-- التذييل: المبلغ + الفرع + التاريخ --}}
                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[9px] text-clinic-muted">
                            <span class="font-mono font-black text-clinic-text text-xs">{{ $pay['amount'] }}</span>
                            <div class="flex items-center gap-2">
                                <span>{{ $pay['branch'] }}</span>
                                <span class="font-mono">{{ $pay['date'] }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center mx-auto">
                            <span class="material-symbols-outlined text-2xl">receipt_long</span>
                        </div>
                        <div class="space-y-1">
                            <h6 class="text-xs font-black text-clinic-text">لا توجد عمليات دفع مسجلة</h6>
                            <p class="text-[10px] text-clinic-muted">لم يتم تسجيل أي معاملات سداد مالية في العيادة حتى الآن.</p>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- ملاحظة: القراءة فقط --}}
            <p class="text-[9px] text-clinic-muted text-center px-4 leading-relaxed">
                <span class="material-symbols-outlined text-[11px] align-middle">info</span>
                حالة الدفع تُحدَّث تلقائياً عبر إشعارات Webhook المباشرة من بوابات الدفع (Moyasar / Paymob).
            </p>
        </div>
    </div>
</x-mobile.layout>
