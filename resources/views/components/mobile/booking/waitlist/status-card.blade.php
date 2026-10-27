@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'requestedDate' => 'الأحد 22 أكتوبر 2026',
    'waitlistPosition' => 2,
    'status' => 'على قائمة الانتظار الذكية',
])

{{--
    ==============================================================================
    🌟 Smart Waitlist Hero Status & Queue Position Card (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-6 shadow-xs text-center space-y-4 select-none">
    <!-- Circular Amber Bell Notification Badge -->
    <div
        class="w-16 h-16 rounded-full bg-amber-500/10 text-amber-500 dark:text-amber-400 flex items-center justify-center mx-auto border border-amber-500/20 shadow-2xs">
        <span class="material-symbols-outlined text-[30px] select-none">notifications_active</span>
    </div>

    <!-- Main Title & Requested Date Subtitle -->
    <div class="space-y-1">
        <h4 class="text-sm font-black text-clinic-text tracking-tight">أنت مسجل في قائمة الانتظار الذكية</h4>
        <p class="text-xs text-clinic-muted font-medium">
            الموعد المطلوب: <span class="font-bold text-clinic-text">{{ $requestedDate }}</span>
        </p>
    </div>

    <!-- Waitlist Rank / Position Row -->
    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3.5 border border-clinic-border/60 flex items-center justify-between text-xs">
        <span class="text-clinic-muted font-bold text-xs">ترتيبك في قائمة الانتظار:</span>
        <span class="font-mono font-black text-clinic-primary text-base" id="waitlist-position-badge">#{{ $waitlistPosition }}</span>
    </div>
</div>
