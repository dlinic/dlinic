@props([
    'prescription' => []
])

@php
    $rx = $prescription;
    $isActive = ($rx['status'] ?? '') === 'نشطة';
    $statusBg = $isActive 
        ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' 
        : 'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20';

    $typeBadge = match($rx['type'] ?? 'digital') {
        'scanned' => [
            'icon' => 'document_scanner', 
            'label' => 'ورقية مصورة (العيادة)', 
            'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20'
        ],
        'patient_upload' => [
            'icon' => 'upload_file', 
            'label' => 'مرفوعة من المريض (خارجية)', 
            'color' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20'
        ],
        default => [
            'icon' => 'verified', 
            'label' => 'روشتة رقمية معتمدة', 
            'color' => 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20'
        ],
    };
@endphp

<div class="prescription-item-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden transition-all text-right"
     data-status="{{ $isActive ? 'active' : 'expired' }}"
     data-type="{{ $rx['type'] ?? 'digital' }}">
     
    <!-- الرأس: الكود، الطبيب، الحالة، وتاريخ الكشف -->
    <div class="flex items-start justify-between border-b border-clinic-border/60 pb-2.5">
        <div class="space-y-1">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-xs font-black text-clinic-text">{{ $rx['doctor_name'] }}</span>
                <span class="text-[9px] font-black px-2 py-0.2 rounded-md {{ $statusBg }} border">
                    {{ $rx['status'] }}
                </span>
            </div>
            <p class="text-[10px] text-clinic-muted font-medium">{{ $rx['doctor_specialty'] }}</p>
        </div>
        
        <div class="text-left shrink-0 space-y-0.5">
            <span class="text-[10px] font-mono font-bold text-clinic-primary block">{{ $rx['id'] }}</span>
            <span class="text-[9px] text-clinic-muted block font-medium">{{ $rx['date'] }}</span>
        </div>
    </div>

    <!-- شارة نوع ومصدر الروشتة -->
    <div class="flex items-center justify-between">
        <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg {{ $typeBadge['color'] }} border">
            <span class="material-symbols-outlined text-[13px]">{{ $typeBadge['icon'] }}</span>
            {{ $typeBadge['label'] }}
        </span>
        @if (isset($rx['medications_count']))
            <span class="text-[10px] text-clinic-muted font-bold">{{ $rx['medications_count'] }}</span>
        @endif
    </div>

    <!-- التشخيص والملاحظة الطبية -->
    <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40 text-xs">
        <span class="text-[10px] text-clinic-muted font-bold block mb-0.5">التشخيص والملاحظة:</span>
        <span class="font-bold text-clinic-text">{{ $rx['diagnosis'] }}</span>
    </div>

    <!-- المحتوى: قائمة أدوية رقمية أو معاينة صورة روشتة ورقية -->
    @if (($rx['type'] ?? 'record') === 'record')
        <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/50 text-xs text-clinic-muted">
            {{ $rx['summary_notes'] ?? 'تفاصيل الجرعات غير مسجلة في هذا السجل.' }}
        </div>
        @if (!empty($rx['file_url']))
            <a href="{{ $rx['file_url'] }}" target="_blank" rel="noopener" class="block text-center bg-clinic-primary text-white text-[11px] font-black py-2.5 rounded-xl">فتح ملف الروشتة</a>
        @endif
    @elseif (($rx['type'] ?? '') === 'digital')
        <!-- قائمة الأدوية والجرعات الرقمية -->
        <div class="space-y-2">
            <span class="text-[11px] font-black text-clinic-text block px-0.5">الأدوية والجرعات:</span>
            @foreach ($rx['medications'] ?? [] as $med)
                <div class="bg-clinic-bg-subtle/70 rounded-xl p-2.5 border border-clinic-border/60 flex items-start justify-between gap-2 transition-colors">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-[14px]">pill</span>
                        </div>
                        <div class="space-y-0.5 min-w-0">
                            <h5 class="text-xs font-black text-clinic-text truncate">{{ $med['name'] }}</h5>
                            <p class="text-[10px] text-clinic-muted font-bold truncate">
                                {{ $med['dose'] }} • <span class="text-clinic-primary">{{ $med['timing'] }}</span>
                            </p>
                        </div>
                    </div>
                    @if ($isActive && isset($med['remaining_days']) && $med['remaining_days'] > 0)
                        <span class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded-md border border-emerald-500/20 shrink-0 font-mono">
                            متبقي {{ $med['remaining_days'] }} يوم
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <!-- معاينة صورة الروشتة الورقية الأصلية بالحجم المناسب داخل البطاقة -->
        <div class="space-y-2 w-full">
            <div onclick="window.openPrescriptionImageModal && window.openPrescriptionImageModal('{{ $rx['image_url'] }}', '{{ $rx['doctor_name'] }} • {{ $rx['id'] }}')"
                 class="relative w-full rounded-2xl overflow-hidden border border-clinic-border bg-slate-900 group cursor-pointer aspect-video flex items-center justify-center">
                <img src="{{ $rx['image_url'] }}" 
                     alt="صورة الروشتة" 
                     loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300 opacity-90 group-hover:opacity-100" />
                
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent flex items-end justify-between p-3">
                    <span class="text-[10px] text-white font-bold flex items-center gap-1.5 drop-shadow-sm">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">zoom_in</span>
                        اضغط لمعاينة وتكبير الروشتة
                    </span>
                    <span class="text-[9px] font-mono bg-white/20 text-white px-2 py-0.5 rounded backdrop-blur-xs border border-white/20">
                        صورة أصلية
                    </span>
                </div>
            </div>
            @if (isset($rx['summary_notes']))
                <p class="text-[10px] text-clinic-muted font-medium px-1">{{ $rx['summary_notes'] }}</p>
            @endif
        </div>
    @endif

    <!-- أزرار الإجراءات للروشتة -->
    @if (($rx['type'] ?? 'record') !== 'record')
    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-2">
        @if (($rx['type'] ?? 'digital') === 'digital')
            <button type="button" 
                    onclick="window.downloadPrescriptionPdf && window.downloadPrescriptionPdf('{{ $rx['id'] }}')"
                    class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>تحميل PDF</span>
            </button>
        @else
            <button type="button" 
                    onclick="window.openPrescriptionImageModal && window.openPrescriptionImageModal('{{ $rx['image_url'] }}', '{{ $rx['doctor_name'] }} • {{ $rx['id'] }}')"
                    class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">visibility</span>
                <span>معاينة الصورة</span>
            </button>
        @endif

        @if ($rx['can_refill'] ?? false)
            <a href="{{ route('mobile.profile.refill-request', ['prescription_id' => $rx['id']]) }}" 
               class="flex-1 bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 rounded-xl transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">autorenew</span>
                <span>طلب تجديد الروشتة</span>
            </a>
        @endif
    </div>
    @endif
</div>
