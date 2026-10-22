@props([
    'doctorName' => 'د. سارة أحمد حسن',
    'service' => 'كشف أطفال عام واستشارة',
    'date' => 'الخميس 19 أكتوبر 2026',
    'time' => '10:00 ص',
    'branch' => 'فرع الدقي - شارع مصدق، الجيزة',
    'paymentMethod' => 'سداد إلكتروني مؤكد وموثق',
    'qrCode' => '',
])

{{--
    ==============================================================================
    🌟 Booking Success Ticket & QR Code Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 text-right relative overflow-hidden select-none">
    <!-- Doctor & Specialty Row with Official Badge -->
    <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2.5 gap-2">
        <div class="min-w-0">
            <h4 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h4>
            <span class="text-[10px] text-clinic-muted font-bold block mt-0.5 truncate">{{ $service }}</span>
        </div>
        <span
            class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20 shrink-0 flex items-center gap-1">
            <span class="material-symbols-outlined text-[13px]">verified</span>
            <span>مؤكد رسمياً</span>
        </span>
    </div>

    <!-- Appointment Key Details Section (Well Structured Cards) -->
    <div class="space-y-2 text-xs">
        <!-- Date & Time Row -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50">
            <div class="flex items-center gap-2 text-clinic-muted">
                <div class="w-7 h-7 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                </div>
                <span class="font-bold">الموعد والتاريخ</span>
            </div>
            <div class="text-left font-black text-clinic-text flex items-center gap-1.5">
                <span>{{ $date }}</span>
                <span class="text-clinic-muted font-normal">•</span>
                <span class="font-mono text-clinic-primary font-black">{{ $time }}</span>
            </div>
        </div>

        <!-- Branch Row -->
        <div class="flex items-start justify-between bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50 gap-2">
            <div class="flex items-center gap-2 text-clinic-muted shrink-0">
                <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                </div>
                <span class="font-bold">الفرع</span>
            </div>
            <div class="text-left font-bold text-clinic-text text-[11px] leading-snug">
                {{ $branch }}
            </div>
        </div>

        <!-- Payment Status Row -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50">
            <div class="flex items-center gap-2 text-clinic-muted">
                <div class="w-7 h-7 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">payments</span>
                </div>
                <span class="font-bold">حالة الدفع</span>
            </div>
            <span class="font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-xl border border-emerald-500/20 text-xs whitespace-nowrap">
                {{ $paymentMethod ?: 'الدفع عند الوصول (كاش)' }}
            </span>
        </div>
    </div>

    <!-- QR Code Section with Dotted Ticket Separator -->
    <div class="pt-2.5 border-t border-dashed border-clinic-border/70 flex flex-col items-center space-y-1.5 text-center">
        <div class="p-2 bg-white dark:bg-white rounded-2xl shadow-xs border border-slate-200">
            <img src="{{ $qrCode ?: 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=APT-SUCCESS' }}" alt="QR Code" class="w-28 h-28 object-contain" onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=APT-SUCCESS'"/>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold block leading-relaxed max-w-[260px]">
            أظهر هذا الرمز لموظف الاستقبال عند الوصول لتسجيل حضورك فوراً
        </span>
    </div>
</div>
