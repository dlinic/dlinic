@props([
    'timeSlots' => [
        'morning' => [],
        'evening' => [],
    ],
])

{{-- 
    ==============================================================================
    🌟 Time Slots Selection Component (Mobile Booking)
    Interactive morning & evening slot grid with availability indicators.
    ==============================================================================
--}}
<section class="space-y-4" id="step-time-container">
    <x-mobile.section-title 
        title="4. اختر التوقيت المناسب" 
        icon="schedule" 
    />

    <!-- Morning Period -->
    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-3.5 space-y-2.5 shadow-2xs">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[15px]">wb_sunny</span>
                </div>
                <span class="text-xs font-black text-clinic-text">الفترة الصباحية</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-muted">10:00 ص - 01:00 ظ</span>
        </div>

        <div class="grid grid-cols-3 gap-2" id="morning-slots-grid">
            @foreach ($timeSlots['morning'] ?? [] as $index => $slot)
                @php
                    $isAvailable = $slot['is_available'] ?? true;
                    $isFirst = ($index === 0 && $isAvailable);
                @endphp
                <button type="button" 
                        class="booking-time-slot py-2.5 px-2 rounded-xl text-xs font-bold border-2 transition-all select-none active:scale-95 text-center flex items-center justify-center gap-1
                               {{ !$isAvailable 
                                    ? 'bg-clinic-bg-subtle/50 border-clinic-border/60 text-clinic-subtle line-through opacity-50 cursor-not-allowed' 
                                    : ($isFirst 
                                        ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' 
                                        : 'bg-clinic-bg-subtle border-clinic-border hover:border-clinic-primary/50 text-clinic-text cursor-pointer') }}"
                        data-time="{{ $slot['time'] }}"
                        data-value="{{ $slot['value'] }}"
                        {{ !$isAvailable ? 'disabled' : '' }}
                        aria-pressed="{{ $isFirst ? 'true' : 'false' }}">
                    <span dir="ltr">{{ $slot['time'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Evening Period -->
    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-3.5 space-y-2.5 shadow-2xs">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[15px]">dark_mode</span>
                </div>
                <span class="text-xs font-black text-clinic-text">الفترة المسائية</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-muted">05:00 م - 09:00 م</span>
        </div>

        <div class="grid grid-cols-3 gap-2" id="evening-slots-grid">
            @foreach ($timeSlots['evening'] ?? [] as $slot)
                @php
                    $isAvailable = $slot['is_available'] ?? true;
                @endphp
                <button type="button" 
                        class="booking-time-slot py-2.5 px-2 rounded-xl text-xs font-bold border-2 transition-all select-none active:scale-95 text-center flex items-center justify-center gap-1
                               {{ !$isAvailable 
                                    ? 'bg-clinic-bg-subtle/50 border-clinic-border/60 text-clinic-subtle line-through opacity-50 cursor-not-allowed' 
                                    : 'bg-clinic-bg-subtle border-clinic-border hover:border-clinic-primary/50 text-clinic-text cursor-pointer' }}"
                        data-time="{{ $slot['time'] }}"
                        data-value="{{ $slot['value'] }}"
                        {{ !$isAvailable ? 'disabled' : '' }}
                        aria-pressed="false">
                    <span dir="ltr">{{ $slot['time'] }}</span>
                </button>
            @endforeach
        </div>
    </div>
</section>
