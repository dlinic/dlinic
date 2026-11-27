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
            <h3 class="text-xs font-black text-clinic-text leading-tight">{{ $data['doctor_name'] ?? __('mobile.booking.doctor_mini_hero.default_name') }}</h3>
            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $data['clinic_branch'] ?? __('mobile.profile.components.refill_main_branch_fallback') }}</p>
        </div>
        <span
            class="text-[10px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg border border-clinic-primary/20 select-none">
            {{ $data['prescription_id'] ?? 'RX-2026-894' }}
        </span>
    </div>
    <div class="flex items-center justify-between text-[11px] font-bold text-clinic-muted pt-0.5">
        <span>{{ __('mobile.profile.components.refill_allowed_prefix') }} <strong class="text-emerald-600 font-mono">{{ __('mobile.profile.components.refill_times_count', ['count' => $data['allowed_refills'] ?? 2]) }}</strong></span>
        <span>{{ __('mobile.profile.components.refill_used_prefix') }} <strong class="font-mono text-clinic-text">{{ $data['refills_used'] ?? 0 }}</strong></span>
    </div>
</div>
