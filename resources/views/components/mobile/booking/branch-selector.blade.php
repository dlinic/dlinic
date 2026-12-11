@props([
    'branches' => [],
    'selectedBranchId' => '',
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
            :title="__('mobile.booking.branch_selector.title')" 
            icon="domain" 
        />
        <span class="text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2 py-0.5 rounded-full border border-clinic-border">
            {{ __('mobile.booking.branch_selector.available_branches_count', ['count' => count($branches)]) }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-3" id="branches-selector-list">
        @foreach ($branches as $branch)
            @php
                $isSelected = ((string) $branch['id'] === (string) $selectedBranchId);
                $glowClass = $isSelected ? 'clinic-glow-primary ring-2 ring-clinic-primary/30' : 'hover:border-clinic-primary/40';
                $iconBg = 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20';
                $badgeBg = $isSelected ? 'bg-clinic-primary text-white' : 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20';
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
                                <span class="branch-city-badge text-[9px] font-black px-2.5 py-0.5 rounded-full {{ $badgeBg }} transition-all flex items-center gap-1.5">
                                    <span class="branch-city-dot w-1.5 h-1.5 rounded-full {{ $isSelected ? 'bg-white' : 'bg-clinic-primary' }}"></span>
                                    <span>{{ $branch['city'] ?? __('mobile.booking.branch_selector.default_country') }}</span>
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

                <!-- Working Days & Hours (from the branch's active schedules; days with the same periods share a row) -->
                @if (! empty($branch['schedule_groups']))
                    <div class="mt-3 pt-2.5 border-t border-clinic-border/60 space-y-1.5 text-[10px] text-clinic-muted">
                        @foreach ($branch['schedule_groups'] as $group)
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">event_available</span>
                                    <span class="font-semibold leading-relaxed">{{ $group['days'] }}</span>
                                </div>
                                <div class="flex items-center gap-1 font-bold text-clinic-text bg-clinic-bg-subtle px-2 py-0.5 rounded-lg border border-clinic-border/60">
                                    <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0">schedule</span>
                                    <span class="leading-relaxed">{{ $group['hours'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif (! empty($branch['working_days']) || ! empty($branch['working_hours']))
                    <div class="mt-3 pt-2.5 border-t border-clinic-border/60 flex flex-wrap items-center justify-between gap-2 text-[10px] text-clinic-muted">
                        @if (! empty($branch['working_days']))
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">event_available</span>
                                <span class="font-semibold leading-relaxed">{{ $branch['working_days'] }}</span>
                            </div>
                        @endif
                        @if (! empty($branch['working_hours']))
                            <div class="flex items-center gap-1 font-bold text-clinic-text bg-clinic-bg-subtle px-2 py-0.5 rounded-lg border border-clinic-border/60">
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0">schedule</span>
                                <span class="whitespace-nowrap">{{ $branch['working_hours'] }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</section>
