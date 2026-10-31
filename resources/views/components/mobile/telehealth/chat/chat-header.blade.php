@props([
    'avatar' => '',
    'doctorName' => 'طبيب العيادة المعالج',
    'statusText' => 'متصل الآن • متوسط الرد 5 دقائق',
    'audioCallUrl' => route('mobile.telehealth.audio-call'),
    'videoCallUrl' => route('mobile.telehealth.video-call'),
    'backUrl' => route('mobile.home'),
])

{{--
    ==============================================================================
    💬 Live Chat Header Component
    ==============================================================================
--}}
<header class="bg-clinic-card border-b border-clinic-border px-4 pb-3 pt-safe-header flex items-center justify-between flex-shrink-0 z-40 select-none shadow-2xs sticky top-0" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
    <div class="flex items-center gap-3 min-w-0">
        <!-- زر الرجوع -->
        <a href="{{ $backUrl }}"
           class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors shrink-0"
           title="الرجوع">
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </a>

        <!-- صورة الطبيب مع بادج الاتصال -->
        <div class="relative shrink-0">
            <img src="{{ $avatar ?: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80' }}"
                 alt="{{ $doctorName }}"
                 class="w-10 h-10 rounded-full object-cover border border-clinic-primary/25 shadow-2xs" />
            <span class="absolute bottom-0 -left-0.5 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-clinic-card animate-pulse" title="متصل الآن"></span>
        </div>

        <!-- بيانات الطبيب وحالة الرد -->
        <div class="text-right min-w-0">
            <div class="flex items-center gap-1.5">
                <h2 class="text-xs font-black text-clinic-text leading-tight truncate">{{ $doctorName }}</h2>
                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0" title="طبيب معتمد">verified</span>
            </div>
            <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold block truncate mt-0.5">{{ $statusText }}</span>
        </div>
    </div>

    <!-- أزرار المكالمات العاجلة (صوتية وفيديو) -->
    <div class="flex items-center gap-1.5 shrink-0">
        <a href="{{ $audioCallUrl }}"
           title="بدء مكالمة صوتية مع الطبيب"
           class="w-8 h-8 rounded-xl bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 flex items-center justify-center transition-all active:scale-95 shadow-2xs cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">call</span>
        </a>
        <a href="{{ $videoCallUrl }}"
           title="بدء استشارة فيديو مباشرة"
           class="w-8 h-8 rounded-xl bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 flex items-center justify-center transition-all active:scale-95 shadow-2xs cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">videocam</span>
        </a>
    </div>
</header>
