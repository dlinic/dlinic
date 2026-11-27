@props([
    'chatUrl' => route('mobile.telehealth.chat'),
])

{{-- 
    ==============================================================================
    🎮 Interactive Floating Call Controls Dock Component
    ==============================================================================
--}}
<div class="relative z-20 p-5 pb-6 flex flex-col items-center space-y-3.5 select-none">
    <!-- صف أزرار التحكم الخمسة التفاعلية -->
    <div class="flex items-center justify-center gap-3 w-full">
        <!-- 1. Mute / Unmute Microphone -->
        <button type="button" 
                id="toggleMicBtn" 
                class="w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group" 
                title="{{ __('mobile.telehealth.audio.mic_title') }}">
            <span class="material-symbols-outlined text-[22px] transition-transform group-hover:scale-110" id="micIcon">mic</span>
        </button>

        <!-- 2. Enable / Disable Camera -->
        <button type="button" 
                id="toggleCamBtn" 
                class="w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group" 
                title="{{ __('mobile.telehealth.pre_call.toggle_cam_title') }}">
            <span class="material-symbols-outlined text-[22px] transition-transform group-hover:scale-110" id="camIcon">videocam</span>
        </button>

        <!-- 3. Prominent End Call Button -->
        <button type="button" 
                id="endCallBtn" 
                class="w-14 h-14 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center shadow-lg shadow-rose-600/40 active:scale-90 transition-all cursor-pointer border border-rose-500/30" 
                title="{{ __('mobile.telehealth.video.end_call_title') }}">
            <span class="material-symbols-outlined text-[28px] rotate-[135deg]">call</span>
        </button>

        <!-- 4. Switch Camera (Front / Rear) -->
        <button type="button" 
                id="flipCamBtn" 
                class="w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group" 
                title="{{ __('mobile.telehealth.video.switch_camera_title') }}">
            <span class="material-symbols-outlined text-[22px] transition-transform group-hover:rotate-180 duration-300">flip_camera_ios</span>
        </button>

        <!-- 5. Instant Live Chat Shortcut -->
        <a href="{{ $chatUrl }}" 
           class="w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 backdrop-blur-md border border-white/15 flex items-center justify-center text-white transition-all cursor-pointer shadow-sm group" 
           title="{{ __('mobile.telehealth.video.open_chat_title') }}">
            <span class="material-symbols-outlined text-[22px] transition-transform group-hover:scale-110">chat</span>
        </a>
    </div>

    <!-- Encryption & Security Badge -->
    <div class="flex items-center justify-center gap-1.5 text-[10px] text-white/70 font-medium pt-0.5">
        <span class="material-symbols-outlined text-[14px] text-emerald-400 shrink-0">lock</span>
        <span>{{ __('mobile.telehealth.video.encrypted_call_note') }}</span>
    </div>

    <!-- مؤشر العودة للشاشة الرئيسية في وضع ملء الشاشة -->
    <div class="w-32 h-1 bg-white/20 rounded-full mx-auto mt-1"></div>
</div>
