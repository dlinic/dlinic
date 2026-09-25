@props([
    'notice' => 'محادثة خاصة بموعدك القادم: الخميس 19 أكتوبر - فرع المعادي',
    'detailsUrl' => route('mobile.booking.appointment-details')
])

{{--
    ==============================================================================
    📅 Appointment Medical Context Notice Bar Component
    ==============================================================================
--}}
<div class="bg-clinic-primary-soft/90 border-b border-clinic-primary/20 px-3.5 py-1.5 flex items-center justify-between text-[10px] text-clinic-text flex-shrink-0 z-30 select-none">
    <div class="flex items-center gap-1.5 truncate">
        <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">event_note</span>
        <span class="font-bold truncate text-clinic-text">{{ $notice }}</span>
    </div>
    <a href="{{ $detailsUrl }}"
       class="text-clinic-primary font-black hover:underline shrink-0 text-[10px] mr-2 px-1.5 py-0.5 rounded-md hover:bg-clinic-primary/10 transition-colors">
        التفاصيل
    </a>
</div>
