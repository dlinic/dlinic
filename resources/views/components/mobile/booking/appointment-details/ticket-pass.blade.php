@props([
    'bookingId' => 'APT-2026-908',
    'status' => 'مؤكد ومعتمد',
    'statusKey' => 'confirmed',
    'doctorName' => 'د. أحمد خليل',
    'doctorSpecialty' => 'استشاري القلب والقسطرة التداخلية',
    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
    'service' => 'كشف استشاري قلب وقسطرة',
    'patientName' => 'محمد صابر إبراهيم',
    'patientPhone' => '01012345678',
    'date' => 'الخميس 19 أكتوبر 2026',
    'time' => '04:30 م',
    'fee' => '450 ج.م',
    'paidStatus' => 'مدفوع إلكترونياً (Visa ****4012)',
    'qrCode' => '',
])

@php
    $statusBadgeClass = match($statusKey) {
        'confirmed' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30',
        'cancelled', 'rejected' => 'bg-rose-500/20 text-rose-300 border-rose-400/30',
        'rescheduled', 'pending' => 'bg-amber-500/20 text-amber-300 border-amber-400/30',
        default => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30',
    };
@endphp

{{--
    ==============================================================================
    🌟 Digital Boarding Pass Ticket Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 overflow-hidden shadow-xs relative select-none text-right">
    <!-- 1. ترويسة التذكرة المتدرجة الرسمية -->
    <div
        class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent p-4 text-white flex items-center justify-between gap-2 border-b border-clinic-primary-hover">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-10 h-10 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0 border border-white/20 shadow-2xs">
                <span class="material-symbols-outlined text-[20px] text-white">confirmation_number</span>
            </div>
            <div class="min-w-0">
                <span class="text-[10px] text-white/80 font-bold block">رقم التذكرة الإلكترونية</span>
                <span class="text-xs font-mono font-black tracking-wider text-white truncate block" id="ticket-booking-code">{{ $bookingId }}</span>
            </div>
        </div>

        <span class="{{ $statusBadgeClass }} text-[10px] font-black px-2.5 py-1 rounded-full border shadow-2xs shrink-0" id="appointment-status-badge">
            {{ $status }}
        </span>
    </div>

    <!-- 2. جسم التذكرة الداخلي -->
    <div class="p-4 space-y-3.5">
        <!-- صف الطبيب والتخصص -->
        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3 gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ $avatar }}"
                     alt="{{ $doctorName }}"
                     class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shadow-2xs shrink-0"/>
                <div class="min-w-0">
                    <h4 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h4>
                    <span class="text-[10px] text-clinic-muted font-bold block truncate mt-0.5">{{ $doctorSpecialty }}</span>
                    <span class="text-[10px] text-clinic-primary font-bold block mt-0.5 truncate">{{ $service }}</span>
                </div>
            </div>
        </div>

        <!-- بيانات المريض المسجل -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle/80 px-3.5 py-2.5 rounded-2xl border border-clinic-border/60 text-xs gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[15px]">person</span>
                </div>
                <span class="font-bold text-clinic-text truncate">{{ $patientName }}</span>
            </div>
            <span class="font-mono font-bold text-clinic-muted text-[11px] shrink-0 dir-ltr">{{ $patientPhone }}</span>
        </div>

        <!-- شبكة تفاصيل الموعد (2x2 Grid) -->
        <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                <span class="text-[10px] text-clinic-muted font-bold block">التاريخ واليوم:</span>
                <span class="font-black text-clinic-text text-[11px] block leading-tight truncate">{{ $date }}</span>
            </div>

            <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                <span class="text-[10px] text-clinic-muted font-bold block">التوقيت المحدد:</span>
                <span class="font-mono font-black text-clinic-primary text-xs block leading-tight">{{ $time }}</span>
            </div>

            <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                <span class="text-[10px] text-clinic-muted font-bold block">قيمة الكشف:</span>
                <span class="font-black text-clinic-text text-xs block leading-tight">{{ $fee }}</span>
            </div>

            <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                <span class="text-[10px] text-clinic-muted font-bold block">حالة السداد:</span>
                <span class="font-black text-emerald-600 dark:text-emerald-400 text-[10px] block truncate leading-tight">{{ $paidStatus }}</span>
            </div>
        </div>

        <!-- الباركود / QR Code لدخول كشك العيادة الذاتي -->
        <div class="pt-3 border-t border-dashed border-clinic-border/70 flex flex-col items-center space-y-2 text-center">
            <div class="p-3 bg-white rounded-2xl shadow-xs border border-slate-200">
                <img src="{{ $qrCode }}" alt="QR Code" class="w-36 h-36 object-contain"/>
            </div>
            <span class="text-[10px] text-clinic-muted font-bold block leading-relaxed max-w-[270px]">
                امسح الرمز في كشك الاستقبال بالعيادة لتسجيل الحضور فوراً
            </span>
        </div>
    </div>
</div>
