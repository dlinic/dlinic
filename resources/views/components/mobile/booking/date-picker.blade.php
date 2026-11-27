@props([
    'selectedDate' => '',
    'upcomingDates' => []
])

<div class="w-full space-y-2.5 text-start">
    <div class="flex items-center justify-between px-0.5">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[16px]">calendar_month</span>
            </div>
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.date_picker.title') }}</h4>
        </div>
        <div class="inline-flex items-center gap-1 text-[10px] text-clinic-primary bg-clinic-primary-soft border border-clinic-primary/20 px-2 py-0.5 rounded-lg font-bold">
            <span class="material-symbols-outlined text-[12px]">schedule</span>
            <span>{{ !empty($upcomingDates[0]['month_name']) ? $upcomingDates[0]['month_name'] . ' ' . \Carbon\Carbon::now()->format('Y') : \Carbon\Carbon::now()->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
        </div>
    </div>

    <!-- شريط الأيام الأفقي القابل للتمرير بنمط العيادة الفخم -->
    <div class="flex gap-2 overflow-x-auto pb-2 hide-scrollbar select-none" id="date-strip-container">
        @foreach ($upcomingDates as $index => $day)
            @php
                $dateStr = $day['date_string'] ?? $day['date'] ?? '';
                $dayName = $day['day_name'] ?? '';
                $dayNum = $day['day_number'] ?? $day['dayNum'] ?? '';
                $isAvailable = $day['is_available'] ?? true;
                $isSelected = (!empty($selectedDate) && $dateStr === $selectedDate);
            @endphp
            <button type="button" 
                data-date="{{ $dateStr }}" 
                data-day-name="{{ $dayName }}"
                data-day-number="{{ $dayNum }}"
                data-is-available="{{ $isAvailable ? 'true' : 'false' }}"
                data-status-text="{{ $day['status_text'] ?? '' }}"
                {{ !$isAvailable ? 'disabled' : '' }} 
                class="booking-date-chip flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border active:scale-95 {{ !$isAvailable ? 'bg-clinic-card/40 border-dashed border-clinic-border/60 opacity-40 cursor-not-allowed' : ($isSelected ? 'bg-gradient-to-b from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs font-bold' : 'bg-clinic-card border-clinic-border hover:border-clinic-primary/50 text-clinic-text hover:bg-clinic-bg-subtle/60 shadow-2xs') }}">
                <span class="chip-day-label text-[10px] font-bold {{ $isSelected ? 'text-white/90' : 'text-clinic-muted' }}">{{ $dayName }}</span>
                <span class="chip-day-number text-base font-black {{ $isSelected ? 'text-white' : 'text-clinic-text' }} font-mono">{{ $dayNum }}</span>
                <span class="chip-dot w-1.5 h-1.5 rounded-full {{ $isSelected ? 'bg-white' : '' }} mt-0.5"></span>
            </button>
        @endforeach
    </div>
</div>
