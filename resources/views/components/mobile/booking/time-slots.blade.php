@props([
    'selectedSlotId' => '10:30 ص',
    'timeSlots' => [
        'morning' => [
            ['time' => '09:00 ص', 'value' => '09:00:00', 'is_available' => true],
            ['time' => '09:30 ص', 'value' => '09:30:00', 'is_available' => true],
            ['time' => '10:00 ص', 'value' => '10:00:00', 'is_available' => false],
            ['time' => '10:30 ص', 'value' => '10:30:00', 'is_available' => true],
            ['time' => '11:00 ص', 'value' => '11:00:00', 'is_available' => true],
            ['time' => '11:30 ص', 'value' => '11:30:00', 'is_available' => true],
        ],
        'evening' => [
            ['time' => '05:00 م', 'value' => '17:00:00', 'is_available' => true],
            ['time' => '05:30 م', 'value' => '17:30:00', 'is_available' => false],
            ['time' => '06:00 م', 'value' => '18:00:00', 'is_available' => true],
            ['time' => '06:30 م', 'value' => '18:30:00', 'is_available' => true],
            ['time' => '07:00 م', 'value' => '19:00:00', 'is_available' => true],
            ['time' => '07:30 م', 'value' => '19:30:00', 'is_available' => false],
        ]
    ]
])

<div class="w-full space-y-4 text-right">
    <!-- الفترة الصباحية -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-0.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                    <span class="material-symbols-outlined text-[16px]">wb_sunny</span>
                </div>
                <span class="text-xs font-black text-clinic-text">الفترة الصباحية</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-bold">09:00 ص - 12:00 م</span>
        </div>

        <div class="grid grid-cols-3 gap-2" id="morning-slots-grid">
            @foreach ($timeSlots['morning'] ?? [] as $index => $slot)
                @php
                    $slotId = $slot['id'] ?? $slot['value'] ?? $slot['time'] ?? 'slot_' . $index;
                    $slotTime = $slot['time'] ?? '';
                    $isAvailable = $slot['is_available'] ?? true;
                    $isSelected = ($slotTime === '10:30 ص' || $slotId === $selectedSlotId);
                @endphp
                <button type="button" 
                    data-slot-id="{{ $slotId }}" 
                    data-time="{{ $slotTime }}"
                    {{ !$isAvailable ? 'disabled' : '' }} 
                    class="booking-slot-btn py-2.5 px-3 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1.5 border active:scale-95 {{ !$isAvailable ? 'bg-clinic-card/40 border-dashed border-clinic-border/60 text-clinic-muted/40 line-through cursor-not-allowed opacity-40' : ($isSelected ? 'bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs' : 'bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer') }}">
                    <span class="material-symbols-outlined text-[15px] {{ $isSelected ? 'text-white' : 'text-clinic-muted' }}">wb_sunny</span>
                    <span class="font-mono">{{ $slotTime }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- الفترة المسائية -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-0.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                    <span class="material-symbols-outlined text-[16px]">nights_stay</span>
                </div>
                <span class="text-xs font-black text-clinic-text">الفترة المسائية</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-bold">05:00 م - 08:00 م</span>
        </div>

        <div class="grid grid-cols-3 gap-2" id="evening-slots-grid">
            @foreach ($timeSlots['evening'] ?? [] as $index => $slot)
                @php
                    $slotId = $slot['id'] ?? $slot['value'] ?? $slot['time'] ?? 'slot_ev_' . $index;
                    $slotTime = $slot['time'] ?? '';
                    $isAvailable = $slot['is_available'] ?? true;
                    $isSelected = ($slotTime === $selectedSlotId || $slotId === $selectedSlotId);
                @endphp
                <button type="button" 
                    data-slot-id="{{ $slotId }}" 
                    data-time="{{ $slotTime }}"
                    {{ !$isAvailable ? 'disabled' : '' }} 
                    class="booking-slot-btn py-2.5 px-3 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1.5 border active:scale-95 {{ !$isAvailable ? 'bg-clinic-card/40 border-dashed border-clinic-border/60 text-clinic-muted/40 line-through cursor-not-allowed opacity-40' : ($isSelected ? 'bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs' : 'bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer') }}">
                    <span class="material-symbols-outlined text-[15px] {{ $isSelected ? 'text-white' : 'text-clinic-muted' }}">nights_stay</span>
                    <span class="font-mono">{{ $slotTime }}</span>
                </button>
            @endforeach
        </div>
    </div>
</div>
