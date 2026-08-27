@props([
    'loginUrl' => '/mobile/login',
    'registerUrl' => '/mobile/register',
    'guestBookingUrl' => '/mobile/booking',
])

{{--
    ==============================================================================
    🌟 Auth Options Group Component
    Primary Login, Register, and Guest Booking actions.
    ==============================================================================
--}}
<div class="space-y-3 pt-4 select-none">
    <!-- Login Button -->
    <a href="{{ $loginUrl }}"
       class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
        <span>تسجيل الدخول</span>
    </a>

    <!-- Register Button -->
    <a href="{{ $registerUrl }}"
       class="w-full py-3.5 px-4 bg-clinic-card hover:bg-clinic-primary-light active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-2xs transition-all cursor-pointer">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
        <span>إنشاء حساب مريض جديد</span>
    </a>

    <!-- Guest Booking Link -->
    <div class="pt-2">
        <a href="{{ $guestBookingUrl }}"
           class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors inline-flex items-center justify-center gap-1 mx-auto py-1 px-3 rounded-xl hover:bg-clinic-primary-light cursor-pointer">
            <span>المتابعة كزائر لحجز موعد سريع</span>
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_back</span>
        </a>
    </div>
</div>
