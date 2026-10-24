@props([
    'data' => []
])

{{--
    ==============================================================================
    🌟 Active Prescription Header Card Component
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
        <div>
            <h3 class="text-xs font-black text-clinic-text leading-tight">{{ $data['doctor_name'] ?? 'د. سارة أحمد حسن' }}</h3>
            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $data['clinic_branch'] ?? 'فرع التجمع الخامس - القاهرة' }}</p>
        </div>
        <span
            class="text-[10px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg border border-clinic-primary/20 select-none">
            {{ $data['prescription_id'] ?? 'RX-2026-894' }}
        </span>
    </div>
    <div class="flex items-center justify-between text-[11px] font-bold text-clinic-muted pt-0.5">
        <span>مرات التكرار المتاحة: <strong class="text-emerald-600 font-mono">{{ $data['allowed_refills'] ?? 2 }} مرات</strong></span>
        <span>المستهلك: <strong class="font-mono text-clinic-text">{{ $data['refills_used'] ?? 0 }}</strong></span>
    </div>
</div>
