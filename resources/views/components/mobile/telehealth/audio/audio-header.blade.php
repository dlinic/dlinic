@props([
    'backUrl' => route('mobile.telehealth.chat'),
    'quality' => null,
])

@php
    $quality = $quality ?? __('mobile.telehealth.audio.subtitle');
@endphp

{{-- 
    ==============================================================================
    📞 Audio Consultation Top Header Component (Dark Immersive Styling)
    ==============================================================================
--}}
<header class="p-4 flex items-center justify-between select-none relative z-20">
    <!-- زر الرجوع إلى المحادثة بتصميم زجاجي داكن -->
    <a href="{{ $backUrl }}" 
       title="{{ __('mobile.telehealth.audio.back_to_chat') }}"
       class="w-9 h-9 rounded-2xl bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white hover:bg-black/60 transition-all cursor-pointer active:scale-95 shadow-sm">
        <span class="material-symbols-outlined text-[20px] ltr:rotate-180">arrow_forward</span>
    </a>

    <!-- كبسولة جودة وتشفير الصوت -->
    <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-900/80 backdrop-blur-md border border-white/10 text-emerald-400 shadow-sm text-[10px] font-bold font-mono">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
        <span class="material-symbols-outlined text-[13px] text-emerald-400">lock</span>
        <span>{{ $quality }}</span>
    </div>
</header>
