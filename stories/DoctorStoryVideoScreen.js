/**
 * 🎥 DoctorStoryVideoScreen Component for Storybook
 * شاشة ستوري وفيديوهات نصائح الطبيب التثقيفية (Screen 19)
 */
export const createDoctorStoryVideoScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والأوعية الدموية',
    videoTitle = '3 أخطاء شائعة جداً عند قياس ضغط الدم بالمنزل 🩺'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-slate-950 rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-white font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-black/40 backdrop-blur-md border-b border-white/10 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-white font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-white">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Full Background Video Preview -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1579684385127-1ef15d508118?w=800&auto=format&fit=crop&q=80" alt="Doctor Video Reel" class="w-full h-full object-cover opacity-90" />
            <div class="absolute inset-0 bg-gradient-to-b from-black/70 via-transparent to-black/90 pointer-events-none"></div>
        </div>

        <!-- 🔹 3. Top Story Segment Bars -->
        <div class="relative z-20 px-4 pt-2 flex items-center gap-1.5">
            <div class="flex-1 h-1 bg-white rounded-full"></div>
            <div class="flex-1 h-1 bg-white/40 rounded-full"></div>
            <div class="flex-1 h-1 bg-white/40 rounded-full"></div>
        </div>

        <!-- Top Doctor Header Pill -->
        <div class="relative z-20 px-4 pt-3 flex items-center justify-between">
            <div class="flex items-center gap-2.5 bg-black/40 backdrop-blur-md py-1.5 px-3 rounded-full border border-white/15">
                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" alt="${doctorName}" class="w-8 h-8 rounded-full object-cover border border-white/30" />
                <div class="text-right">
                    <h2 class="text-xs font-bold text-white flex items-center gap-1">
                        ${doctorName}
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary fill">verified</span>
                    </h2>
                    <span class="text-[9px] text-blue-200 block">فيديو طبي مباشر</span>
                </div>
            </div>

            <button type="button" data-nav-back class="w-9 h-9 rounded-full bg-black/40 backdrop-blur-md text-white border border-white/15 flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- 🔹 4. Right-Side Social Interactions -->
        <div class="relative z-20 flex-1 flex items-end justify-between p-4 pb-6">
            
            <!-- Left/Middle: Caption & Fast Booking CTA -->
            <div class="flex-1 max-w-[78%] text-right space-y-2.5">
                <h3 class="text-sm font-black text-white leading-relaxed drop-shadow-md">
                    ${videoTitle}
                </h3>
                <div class="flex flex-wrap gap-1.5">
                    <span class="px-2 py-0.5 rounded-md bg-white/15 backdrop-blur-md text-[10px] text-blue-200">#صحة_القلب</span>
                    <span class="px-2 py-0.5 rounded-md bg-white/15 backdrop-blur-md text-[10px] text-blue-200">#ضغط_الدم</span>
                </div>
                <button type="button" data-nav="booking" class="w-full py-2.5 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-lg shadow-clinic-primary/40 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                    <span>حجز كشف مع الدكتور</span>
                </button>
            </div>

            <!-- Right Action Icons (Like, Comment, Share) -->
            <div class="flex flex-col items-center gap-4 text-center">
                <button type="button" class="flex flex-col items-center gap-1 cursor-pointer">
                    <div class="w-11 h-11 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center text-rose-500">
                        <span class="material-symbols-outlined text-[24px] fill">favorite</span>
                    </div>
                    <span class="text-[10px] font-mono font-bold">1.2K</span>
                </button>

                <button type="button" data-nav="chat" class="flex flex-col items-center gap-1 cursor-pointer">
                    <div class="w-11 h-11 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-[22px]">chat_bubble</span>
                    </div>
                    <span class="text-[10px] font-mono font-bold">48</span>
                </button>

                <button type="button" class="flex flex-col items-center gap-1">
                    <div class="w-11 h-11 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center text-white">
                        <span class="material-symbols-outlined text-[22px]">share</span>
                    </div>
                    <span class="text-[10px]">مشاركة</span>
                </button>
            </div>

        </div>

    </div>
    `;
};
