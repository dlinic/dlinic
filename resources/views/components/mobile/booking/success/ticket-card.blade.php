@props([
    'doctorName' => 'د. أحمد خليل',
    'service' => 'كشف استشاري قلب وقسطرة',
    'date' => 'الخميس 19 أكتوبر 2026',
    'time' => '04:30 م',
    'branch' => 'الفرع الرئيسي - المعادي (شارع النصر)',
    'paymentMethod' => 'بطاقة ائتمانية (مدفوع أونلاين)',
    'qrCode' => '',
])

{{--
    ==============================================================================
    🌟 Booking Success Ticket & QR Code Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-5 shadow-xs space-y-4 text-right relative overflow-hidden select-none">
    <!-- Doctor & Specialty Row with Official Badge -->
    <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3 gap-2">
        <div class="min-w-0">
            <h4 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h4>
            <span class="text-[10px] text-clinic-muted font-bold block mt-0.5 truncate">{{ $service }}</span>
        </div>
        <span
            class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20 shrink-0">
            مؤكد رسمياً
        </span>
    </div>

    <!-- Appointment Key Details Grid -->
    <div class="space-y-2 text-xs">
        <div class="flex items-center justify-between text-clinic-muted">
            <span class="font-medium">الموعد والتاريخ:</span>
            <span class="font-bold text-clinic-text flex items-center gap-1">
                <span>{{ $date }}</span>
                <span>•</span>
                <span class="font-mono text-clinic-primary font-black">{{ $time }}</span>
            </span>
        </div>

        <div class="flex items-center justify-between text-clinic-muted">
            <span class="font-medium">الفرع:</span>
            <span class="font-bold text-clinic-text truncate max-w-[200px]">{{ $branch }}</span>
        </div>

        <div class="flex items-center justify-between text-clinic-muted">
            <span class="font-medium">حالة الدفع:</span>
            <span class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">check_circle</span>
                <span>{{ $paymentMethod }}</span>
            </span>
        </div>
    </div>

    <!-- QR Code Section with Dotted Ticket Separator -->
    <div class="pt-3 border-t border-dashed border-clinic-border/70 flex flex-col items-center space-y-2 text-center">
        <div class="p-2.5 bg-white dark:bg-white rounded-2xl shadow-xs border border-slate-200">
            <img src="{{ $qrCode }}" alt="QR Code" class="w-32 h-32 object-contain"/>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold block leading-relaxed max-w-[260px]">
            أظهر هذا الرمز لموظف الاستقبال عند الوصول لتسجيل حضورك فوراً
        </span>
    </div>
</div>
