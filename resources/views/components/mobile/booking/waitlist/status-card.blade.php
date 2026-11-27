@props([
    'doctorName' => null,
    'requestedDate' => null,
    'waitlistPosition' => 2,
    'status' => null,
])
@php
    $doctorName = $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name');
    $requestedDate = $requestedDate ?? __('mobile.booking.waitlist_comp.default_requested_date');
    $status = $status ?? __('mobile.booking.waitlist_comp.default_status');
@endphp

<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-6 shadow-xs text-center space-y-4 select-none">
    <!-- Circular Amber Bell Notification Badge -->
    <div
        class="w-16 h-16 rounded-full bg-amber-500/10 text-amber-500 dark:text-amber-400 flex items-center justify-center mx-auto border border-amber-500/20 shadow-2xs">
        <span class="material-symbols-outlined text-[30px] select-none">notifications_active</span>
    </div>

    <!-- Main Title & Requested Date Subtitle -->
    <div class="space-y-1">
        <h4 class="text-sm font-black text-clinic-text tracking-tight">{{ __('mobile.booking.waitlist_comp.registered_title') }}</h4>
        <p class="text-xs text-clinic-muted font-medium">
            {{ __('mobile.booking.waitlist_comp.requested_date_label') }} <span class="font-bold text-clinic-text">{{ $requestedDate }}</span>
        </p>
    </div>

    <!-- Waitlist Rank / Position Row -->
    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3.5 border border-clinic-border/60 flex items-center justify-between text-xs">
        <span class="text-clinic-muted font-bold text-xs">{{ __('mobile.booking.waitlist_comp.your_position_label') }}</span>
        <span class="font-mono font-black text-clinic-primary text-base" id="waitlist-position-badge">#{{ $waitlistPosition }}</span>
    </div>
</div>
