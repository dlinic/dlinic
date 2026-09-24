@props([
    'videoCallUrl' => route('mobile.telehealth.video-call'),
    'audioCallUrl' => route('mobile.telehealth.audio-call'),
])

<div class="space-y-2 text-center">
    <!-- زر الدخول الرئيسي لغرفة الاستشارة المباشرة بتدرج ألوان الهوية المعتمد -->
    <a href="{{ $videoCallUrl }}" 
       id="btn-enter-video-call"
       class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer group">
        <span class="material-symbols-outlined text-[19px] group-hover:scale-110 transition-transform">videocam</span>
        <span>دخول غرفة الاستشارة الطبية المباشرة</span>
        <span class="material-symbols-outlined text-[16px] rotate-180 transition-transform group-hover:-translate-x-1">arrow_forward</span>
    </a>

    <!-- خيار بديل للاستشارة الصوتية فقط -->
    <div>
        <a href="{{ $audioCallUrl }}" 
           class="inline-flex items-center gap-1.5 text-[10px] font-bold text-clinic-muted hover:text-clinic-primary transition-colors py-0.5">
            <span class="material-symbols-outlined text-[14px]">call</span>
            <span>هل تفضل الاستشارة الصوتية بدون فيديو؟ اضغط هنا</span>
        </a>
    </div>
</div>
