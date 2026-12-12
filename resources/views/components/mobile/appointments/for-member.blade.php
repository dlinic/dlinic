@props(['apt' => []])
@if (! empty($apt['for_member']))
    <div class="flex items-center gap-1.5 text-[11px] font-black text-clinic-primary bg-clinic-primary-light border border-clinic-primary/15 rounded-xl px-2.5 py-1.5 w-fit">
        <span class="material-symbols-outlined text-[15px]">family_restroom</span>
        {{ __('الحجز لـ :name', ['name' => $apt['for_member']]) }}
    </div>
@endif
