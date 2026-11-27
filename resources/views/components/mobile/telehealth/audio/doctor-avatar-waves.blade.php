@props([
    'avatar' => '',
    'doctorName' => null,
    'specialty' => null,
    'initialDuration' => '12:45',
    'statusText' => null,
])

@php
    $doctorName = $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name');
    $specialty = $specialty ?? __('mobile.profile.components.bp_advice_default_specialty');
    $statusText = $statusText ?? __('mobile.telehealth.audio.active_heading');
@endphp

{{-- 
    ==============================================================================
    🌊 Concentric Soundwave Rings & Doctor Identity Card Component (Dark Immersive)
    ==============================================================================
--}}
<div class="flex flex-col items-center justify-center space-y-4 text-center px-4 my-auto select-none relative z-10">
    <!-- الصورة الدائرية مع حلقات موجات الصوت التفاعلية والهالة المتوهجة -->
    <div class="relative flex items-center justify-center my-3">
        <!-- هالة التوهج الخارجية المتوهجة -->
        <div class="absolute -inset-4 bg-emerald-500/20 rounded-full blur-2xl animate-pulse pointer-events-none"></div>

        <!-- حلقة الموجة الخارجية 1 -->
        <div class="absolute w-44 h-44 rounded-full bg-emerald-500/10 border border-emerald-500/20 animate-ping opacity-50 pointer-events-none"></div>
        
        <!-- حلقة الموجة الوسطى 2 -->
        <div class="absolute w-38 h-38 rounded-full bg-emerald-500/15 border border-emerald-500/30 animate-pulse pointer-events-none"></div>

        <!-- صورة الطبيب مع الإطار الزمردي الأنيق والظل -->
        <div class="relative w-32 h-32 rounded-full p-1 bg-slate-900 border border-white/20 shadow-2xl">
            <img src="{{ $avatar ?: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80' }}" 
                 alt="{{ $doctorName }}" 
                 class="w-full h-full rounded-full object-cover shadow-inner border-2 border-emerald-500/40" />
            
            <!-- نقطة الاتصال الصوتي الأخضر المضيء -->
            <span class="absolute bottom-1 end-1 w-6 h-6 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center shadow-xs">
                <span class="w-2.5 h-2.5 rounded-full bg-white animate-pulse"></span>
            </span>
        </div>
    </div>

    <!-- معلومات الطبيب والعداد وحالة الصوت بتصميم داكن فخم -->
    <div class="space-y-2 pt-1 max-w-sm mx-auto">
        <div>
            <h3 class="text-base sm:text-lg font-black text-white tracking-tight">{{ $doctorName }}</h3>
            <p class="text-xs text-slate-400 font-medium mt-0.5">{{ $specialty }}</p>
        </div>

        <!-- عداد مدة المكالمة الحي بتنسيق رقمي بارز -->
        <div class="py-1">
            <span id="audioCallTimer" class="text-sm font-bold text-emerald-400 font-mono tracking-widest bg-slate-900/80 backdrop-blur-md px-4 py-1.5 rounded-full border border-white/10 inline-block shadow-sm">
                {{ $initialDuration }}
            </span>
        </div>

        <!-- موازن موجات الصوت التفاعلي (Equalizer Waveform Visualizer) -->
        <div class="flex items-center justify-center gap-1.5 h-5 pt-1 transition-opacity duration-300" id="audioEqualizerBars">
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-3 shadow-xs"></span>
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-5 [animation-delay:0.15s] shadow-xs"></span>
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-2.5 [animation-delay:0.3s] shadow-xs"></span>
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-6 [animation-delay:0.45s] shadow-xs"></span>
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-4 [animation-delay:0.6s] shadow-xs"></span>
            <span class="w-1 bg-emerald-400 rounded-full animate-bounce h-3 [animation-delay:0.2s] shadow-xs"></span>
        </div>

        <span class="text-xs text-slate-400 font-medium block pt-0.5" id="audioCallStatusText">
            {{ $statusText }}
        </span>
    </div>
</div>
