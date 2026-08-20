@props([
    'branches' => [],
    'selectedBranchId' => 'smouha',
])

{{-- 
    ==============================================================================
    🌟 Branch Selector Component (Mobile Booking)
    Signature cards with dynamic glow, city indicator, and responsive layout.
    ==============================================================================
--}}
<section class="space-y-3" id="step-branch-container">
    <div class="flex items-center justify-between">
        <x-mobile.section-title 
            title="1. اختر فرع العيادة" 
            icon="domain" 
        />
        <span class="text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2 py-0.5 rounded-full border border-clinic-border">
            {{ count($branches) }} فروع متاحة
        </span>
    </div>

    <div class="grid grid-cols-1 gap-3" id="branches-selector-list">
        @foreach ($branches as $branch)
            @php
                $isSelected = ($branch['id'] === $selectedBranchId);
                $isAccent = ($branch['type'] ?? 'primary') === 'accent';
                $glowClass = $isSelected ? ($isAccent ? 'clinic-glow-accent ring-2 ring-clinic-accent/40' : 'clinic-glow-primary ring-2 ring-clinic-primary/40') : 'hover:border-clinic-border/80';
                $iconBg = $isAccent ? 'bg-clinic-accent-soft text-clinic-accent border-clinic-accent/25' : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/25';
                $badgeBg = $isSelected ? ($isAccent ? 'bg-clinic-accent text-white' : 'bg-clinic-primary text-white') : 'bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/80';
            @endphp
            <div class="booking-branch-card relative bg-clinic-card border-2 {{ $isSelected ? 'border-clinic-primary bg-clinic-primary-soft/10 shadow-xs' : 'border-clinic-border' }} {{ $glowClass }} rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group"
                 data-branch-id="{{ $branch['id'] }}"
                 data-branch-name="{{ $branch['name'] }}"
                 data-branch-address="{{ $branch['address'] }}"
                 role="radio"
                 aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                 tabindex="0">
                
                <!-- Main Branch Details Row -->
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl {{ $iconBg }} flex items-center justify-center shrink-0 border shadow-2xs group-hover:scale-105 transition-transform">
                            <span class="material-symbols-outlined text-[22px]">{{ $branch['icon'] ?? 'apartment' }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs font-black text-clinic-text leading-tight truncate group-hover:text-clinic-primary transition-colors">
                                    {{ $branch['name'] }}
                                </h3>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-full {{ $badgeBg }} transition-all flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isSelected ? 'bg-white' : 'bg-emerald-500' }} animate-pulse"></span>
                                    <span>{{ $branch['city'] ?? 'مصر' }}</span>
                                </span>
                            </div>
                            <p class="text-[11px] text-clinic-muted font-medium mt-1 truncate">{{ $branch['address'] }}</p>
                        </div>
                    </div>

                    <!-- Custom Radio Indicator Checkmark -->
                    <div class="branch-radio-check w-6 h-6 rounded-full border-2 {{ $isSelected ? 'border-clinic-primary bg-clinic-primary text-white shadow-xs' : 'border-clinic-subtle/40 bg-clinic-bg-subtle text-transparent' }} flex items-center justify-center shrink-0 transition-all">
                        <span class="material-symbols-outlined text-[14px] font-black">check</span>
                    </div>
                </div>

                <!-- Working Days & Hours Pill Strip -->
                <div class="mt-3 pt-2.5 border-t border-clinic-border/60 flex items-center justify-between gap-2 text-[10px] text-clinic-muted">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">event_available</span>
                        <span class="truncate font-semibold">{{ $branch['working_days'] ?? 'أيام العمل' }}</span>
                    </div>
                    <div class="flex items-center gap-1 font-bold text-clinic-text shrink-0 bg-clinic-bg-subtle px-2 py-0.5 rounded-lg border border-clinic-border/60">
                        <span class="material-symbols-outlined text-[13px] text-clinic-accent">schedule</span>
                        <span dir="rtl">{{ $branch['working_hours'] ?? '' }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
