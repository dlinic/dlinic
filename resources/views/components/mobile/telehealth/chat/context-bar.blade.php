@props([
    'notice' => 'محادثة العيادة',
    'detailsUrl' => '#',
    'hasUpcoming' => false,
])

{{--
    ==============================================================================
    📅 Appointment Medical Context Notice Bar Component
    ==============================================================================
--}}
<div class="bg-clinic-primary-soft/90 border-b border-clinic-primary/20 px-3.5 py-1.5 flex items-center justify-between text-[10px] text-clinic-text flex-shrink-0 z-30 select-none">
    <div class="flex items-center gap-1.5 truncate">
        <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">{{ $hasUpcoming ? 'event_note' : 'domain' }}</span>
        <span class="font-bold truncate text-clinic-text">{{ $notice }}</span>
    </div>
    @if ($hasUpcoming && $detailsUrl !== '#')
        <a href="{{ $detailsUrl }}"
           class="text-clinic-primary font-black hover:underline shrink-0 text-[10px] mr-2 px-2 py-0.5 rounded-md hover:bg-clinic-primary/10 transition-colors flex items-center gap-0.5">
            <span>تفاصيل الموعد</span>
            <span class="material-symbols-outlined text-[12px]">chevron_left</span>
        </a>
    @else
        <button type="button"
                id="btn-open-clinic-details"
                onclick="window.openClinicDetailsSheet && window.openClinicDetailsSheet()"
                class="text-clinic-primary font-black hover:underline shrink-0 text-[10px] mr-2 px-2 py-0.5 rounded-md hover:bg-clinic-primary/10 transition-colors cursor-pointer flex items-center gap-0.5">
            <span>تفاصيل العيادة</span>
            <span class="material-symbols-outlined text-[13px]">info</span>
        </button>
    @endif
</div>
