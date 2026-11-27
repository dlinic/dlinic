@props([
    'videoUrl' => route('mobile.telehealth.video-call'),
    'chatUrl' => route('mobile.telehealth.chat'),
])

{{-- 
    ==============================================================================
    🎛️ Audio Call Bottom Controls Dock Component (Dark Immersive Styling)
    ==============================================================================
--}}
<div class="p-5 pb-8 flex flex-col items-center space-y-4 select-none relative z-20">
    <!-- الأزرار الثلاثة الرئيسية المتطابقة مع التصميم المعتمد الزجاجي -->
    <div class="flex items-center justify-center gap-5 w-full">
        <!-- 1. كتم / تشغيل المايكروفون -->
        <div class="flex flex-col items-center gap-1.5">
            <button type="button" 
                    id="toggleAudioMicBtn" 
                    title="{{ __('mobile.telehealth.audio.mic_title') }}"
                    class="w-14 h-14 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group">
                <span class="material-symbols-outlined text-[24px] transition-transform group-hover:scale-110" id="audioMicIcon">mic</span>
            </button>
            <span class="text-[10px] font-bold text-slate-300" id="audioMicLabel">{{ __('mobile.telehealth.audio.mute_mic') }}</span>
        </div>

        <!-- 2. تشغيل / إيقاف مكبر الصوت (Speaker) -->
        <div class="flex flex-col items-center gap-1.5">
            <button type="button" 
                    id="toggleAudioSpeakerBtn" 
                    title="{{ __('mobile.telehealth.audio.speaker_title') }}"
                    class="w-14 h-14 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group">
                <span class="material-symbols-outlined text-[24px] transition-transform group-hover:scale-110" id="audioSpeakerIcon">volume_up</span>
            </button>
            <span class="text-[10px] font-bold text-slate-300" id="audioSpeakerLabel">{{ __('mobile.telehealth.audio.speaker') }}</span>
        </div>

        <!-- 3. زر إنهاء المكالمة البارز (أحمر ساطع مع هالة ناعمة) -->
        <div class="flex flex-col items-center gap-1.5">
            <button type="button" 
                    id="endAudioCallBtn" 
                    title="{{ __('mobile.telehealth.audio.end_call') }}"
                    class="w-16 h-16 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center shadow-lg shadow-rose-600/40 active:scale-90 transition-all cursor-pointer border border-rose-500/30">
                <span class="material-symbols-outlined text-[30px] rotate-[135deg]">call</span>
            </button>
            <span class="text-[10px] font-bold text-rose-400">{{ __('mobile.telehealth.audio.end_short') }}</span>
        </div>
    </div>

    <!-- أزرار الخدمات الإضافية أثناء المكالمة بتصميم زجاجي أنيق -->
    <div class="flex items-center justify-center gap-3 pt-1">
        <a href="{{ $videoUrl }}" 
           class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 text-white flex items-center gap-1.5 text-[11px] font-bold shadow-sm transition-all">
            <span class="material-symbols-outlined text-[16px] text-emerald-400">videocam</span>
            <span>{{ __('mobile.telehealth.audio.switch_video') }}</span>
        </a>

        <a href="{{ $chatUrl }}" 
           class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 text-white flex items-center gap-1.5 text-[11px] font-bold shadow-sm transition-all">
            <span class="material-symbols-outlined text-[16px] text-emerald-400">chat</span>
            <span>{{ __('mobile.telehealth.audio.live_chat') }}</span>
        </a>
    </div>

    <!-- شارة الأمان وتشفير المكالمة الطبية -->
    <div class="flex items-center justify-center gap-1.5 text-[10px] text-white/70 font-medium pt-1">
        <span class="material-symbols-outlined text-[14px] text-emerald-400 shrink-0">lock</span>
        <span>{{ __('mobile.telehealth.audio.encrypted_note') }}</span>
    </div>

    <!-- مؤشر العودة للشاشة الرئيسية في وضع ملء الشاشة -->
    <div class="w-32 h-1 bg-white/20 rounded-full mx-auto mt-2"></div>
</div>
