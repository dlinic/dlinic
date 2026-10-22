@props([
    'selectedSlotId' => '',
    'timeSlots' => [],
])

@php
    $isTimeSlotEnabled = (bool) ($timeSlots['is_time_slot_enabled'] ?? true);
    $morningSlots = $timeSlots['morning'] ?? [];
    $eveningSlots = $timeSlots['evening'] ?? [];
    $hasMorning = ! empty($morningSlots);
    $hasEvening = ! empty($eveningSlots);
    $workingHours = $timeSlots['working_hours'] ?? '10:00 ص - 10:00 م';
@endphp

<div class="w-full space-y-4 text-right" 
     id="time-slots-container" 
     data-is-time-slot-enabled="{{ $isTimeSlotEnabled ? 'true' : 'false' }}"
     data-working-hours="{{ $workingHours }}">

    @if (! $isTimeSlotEnabled)
        {{-- 🌟 نظام الحجز بأسبقية الحضور (بدون اختيار وقت بالدقيقة) --}}
        <div class="p-4 rounded-2xl bg-clinic-card border border-clinic-border/80 shadow-xs space-y-3 select-none">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                        <span class="material-symbols-outlined text-[18px]">schedule</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">مواعيد استقبال الكشف</h4>
                        <span class="text-[10px] text-clinic-muted font-bold block">{{ $workingHours }}</span>
                    </div>
                </div>
                <span class="text-[10px] font-black text-emerald-600 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                    أسبقية الحضور
                </span>
            </div>

            <div class="p-3 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/50 text-[11px] text-clinic-muted leading-relaxed">
                <p class="font-medium">
                    العيادة تعمل بنظام <strong class="text-clinic-text font-bold">أسبقية الحضور والتسجيل</strong>. يتم تأكيد حجز الموعد لليوم المحدد، وسيكون دورك حسب أسبقية حضورك للعيادة خلال ساعات العمل المقررة.
                </p>
            </div>
        </div>
    @else
        {{-- 🌟 نظام المواعيد المقسمة (Time Slots) --}}

        {{-- الفترة الصباحية (تظهر فقط إذا كان بها مواعيد مفعّلة) --}}
        @if ($hasMorning)
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-0.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                            <span class="material-symbols-outlined text-[16px]">wb_sunny</span>
                        </div>
                        <span class="text-xs font-black text-clinic-text">الفترة الصباحية</span>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">صباحاً</span>
                </div>

                <div class="grid grid-cols-3 gap-2" id="morning-slots-grid">
                    @foreach ($morningSlots as $index => $slot)
                        @php
                            $slotId = $slot['id'] ?? $slot['value'] ?? $slot['time'] ?? 'slot_' . $index;
                            $slotTime = $slot['time'] ?? '';
                            $isAvailable = $slot['is_available'] ?? true;
                            $isSelected = ($slotTime === $selectedSlotId || $slotId === $selectedSlotId);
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
        @endif

        {{-- الفترة المسائية (تظهر فقط إذا كان بها مواعيد مفعّلة) --}}
        @if ($hasEvening)
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-0.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                            <span class="material-symbols-outlined text-[16px]">nights_stay</span>
                        </div>
                        <span class="text-xs font-black text-clinic-text">الفترة المسائية</span>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">مساءً</span>
                </div>

                <div class="grid grid-cols-3 gap-2" id="evening-slots-grid">
                    @foreach ($eveningSlots as $index => $slot)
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
        @endif

        {{-- إذا لم تكن هناك مواعيد في أي فترة لهذا اليوم --}}
        @if (! $hasMorning && ! $hasEvening)
            <div class="p-4 rounded-2xl bg-clinic-card/60 border border-dashed border-clinic-border text-center space-y-1.5">
                <span class="material-symbols-outlined text-[24px] text-clinic-muted block mx-auto">event_busy</span>
                <p class="text-xs font-bold text-clinic-text">لا توجد أوقات كشف متاحة في هذا اليوم</p>
                <p class="text-[11px] text-clinic-muted">يرجى اختيار يوم آخر من شريط المواعيد أعلاه</p>
            </div>
        @endif
    @endif
</div>
