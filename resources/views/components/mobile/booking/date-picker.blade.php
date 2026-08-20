@props([
    'upcomingDates' => [],
])

{{-- 
    ==============================================================================
    🌟 Horizontal Date Picker Strip (Mobile Booking)
    Signature swipeable calendar with gradient active state & live selection capsule.
    ==============================================================================
--}}
<section class="space-y-3" id="step-date-container">
    <div class="flex items-center justify-between">
        <x-mobile.section-title 
            title="3. اختر تاريخ الموعد" 
            icon="calendar_month" 
        />
        <div id="selected-date-display" class="flex items-center gap-1.5 text-[11px] font-black text-clinic-primary bg-clinic-primary-soft/50 px-2.5 py-1 rounded-xl border border-clinic-primary/25 shadow-2xs">
            <span class="material-symbols-outlined text-[14px]">event</span>
            <span>{{ $upcomingDates[0]['label'] ?? 'اليوم' }} ({{ $upcomingDates[0]['date_string'] ?? '' }})</span>
        </div>
    </div>

    <!-- Horizontal Swipeable Date Strip -->
    <div class="flex items-center gap-2.5 overflow-x-auto pb-2.5 pt-1 hide-scrollbar -mx-1 px-1 select-none" id="date-picker-strip">
        @foreach ($upcomingDates as $index => $item)
            @php
                $isDefault = ($index === 0);
            @endphp
            <div class="booking-date-chip flex flex-col items-center justify-center min-w-[72px] py-3.5 px-2 rounded-2xl border-2 {{ $isDefault ? 'clinic-patient-gradient text-white border-white/30 shadow-md scale-102' : 'border-clinic-border bg-clinic-card hover:border-clinic-primary/50 text-clinic-text' }} transition-all duration-200 cursor-pointer active:scale-95 text-center shrink-0 group"
                 data-date="{{ $item['date_string'] }}"
                 data-day-name="{{ $item['day_name'] }}"
                 data-label="{{ $item['label'] }}"
                 data-full-formatted="{{ $item['day_name'] }} {{ $item['day_number'] }} {{ $item['month_name'] }}"
                 role="button"
                 tabindex="0"
                 aria-selected="{{ $isDefault ? 'true' : 'false' }}">
                
                <!-- Day Label / Name -->
                <span class="text-[10px] font-bold {{ $isDefault ? 'text-white/90' : 'text-clinic-muted group-hover:text-clinic-primary' }} chip-day-label leading-tight transition-colors">
                    {{ $item['label'] }}
                </span>

                <!-- Day Number -->
                <span class="text-lg font-black {{ $isDefault ? 'text-white' : 'text-clinic-text' }} chip-day-number my-0.5 tracking-tight">
                    {{ $item['day_number'] }}
                </span>

                <!-- Month Name -->
                <span class="text-[9px] font-medium {{ $isDefault ? 'text-white/80' : 'text-clinic-subtle' }} chip-month-label">
                    {{ $item['month_name'] }}
                </span>
            </div>
        @endforeach
    </div>
</section>
