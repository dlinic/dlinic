@props([
    'branchName' => null,
    'branchAddress' => null,
    'branchPhone' => null,
    'mapUrl' => null,
])
@php
    // Only the branch's own data: no sample address, phone or map pin.
    $branchName = filled($branchName) ? $branchName : __('mobile.booking.appointment_details.branch_default_name');
@endphp

{{--
    ==============================================================================
    🌟 Appointment Details Branch & Location Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 select-none text-right">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div
                class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
            </div>
            <div class="min-w-0">
                <h4 class="text-xs font-black text-clinic-text truncate">{{ $branchName }}</h4>
                @if (filled($branchAddress))
                    <span class="text-[10px] text-clinic-muted font-bold block truncate mt-0.5">{{ $branchAddress }}</span>
                @endif
            </div>
        </div>
    </div>

    @if (filled($branchPhone) || filled($mapUrl))
    <div class="pt-1 flex items-center justify-between gap-2 border-t border-clinic-border/50">
        @if (filled($branchPhone))
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $branchPhone) }}" class="flex items-center gap-1.5 text-xs text-clinic-muted">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">call</span>
                <span class="font-mono font-bold text-[11px] dir-ltr text-clinic-text">{{ $branchPhone }}</span>
            </a>
        @else
            <span></span>
        @endif

        @if (filled($mapUrl))
            <a href="{{ $mapUrl }}"
               id="open-google-maps-btn"
               class="bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 text-[11px] font-bold px-3 py-1.5 rounded-xl transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer active:scale-95">
                <span class="material-symbols-outlined text-[14px]">near_me</span>
                <span>{{ __('mobile.booking.appointment_details.open_in_maps') }}</span>
            </a>
        @endif
    </div>
    @endif
</div>
