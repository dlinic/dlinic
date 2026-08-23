/**
 * 📹 VideoConsultationScreen Component for Storybook
 * شاشة مكالمة الفيديو الطبية عن بُعد المعتمدة من مواصفات Stitch (Screen 6)
 */
export const createVideoConsultationScreen = ({
    doctorName = 'د. أحمد خليل',
    specialty = 'استشاري أمراض القلب والأوعية الدموية',
    callDuration = '14:25',
    isMuted = false,
    isVideoOff = false
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-slate-950 rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.6)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-white font-cairo select-none">
        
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

        <!-- 🔹 2. Full-Screen Video Background Container -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=800&auto=format&fit=crop&q=80" 
                 alt="Doctor Live Stream" 
                 class="w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-b from-black/70 via-transparent to-black/80"></div>
        </div>

        <!-- 🔹 3. Top Call Info Header Overlay -->
        <div class="relative z-20 px-4 py-3 flex items-start justify-between">
            <div class="flex items-center gap-3">
                <div class="bg-black/40 backdrop-blur-md border border-white/20 rounded-2xl p-2 px-3 text-right">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                        <h2 class="text-xs font-extrabold text-white">${doctorName}</h2>
                    </div>
                    <p class="text-[10px] text-white/80">${specialty}</p>
                </div>
            </div>

            <!-- عداد وقت المكالمة وشارة التشفير -->
            <div class="flex flex-col items-end gap-1.5">
                <div class="bg-black/50 backdrop-blur-md border border-white/20 text-emerald-400 px-3 py-1 rounded-full text-xs font-mono font-bold flex items-center gap-1.5 shadow-sm">
                    <span class="material-symbols-outlined text-[14px]">timer</span>
                    <span>${callDuration}</span>
                </div>
                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-blue-500/20 backdrop-blur-md text-[9px] text-blue-200 border border-blue-400/30">
                    <span class="material-symbols-outlined text-[11px]">lock</span>
                    <span>مكالمة مشفرة وآمنة</span>
                </div>
            </div>
        </div>

        <!-- 🔹 4. Picture-in-Picture (PiP) Patient Camera Preview -->
        <div class="relative z-20 px-4 pt-1 flex justify-start">
            <div class="w-24 h-32 rounded-2xl overflow-hidden border-2 border-white/40 shadow-xl bg-slate-900 relative">
                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80" 
                     alt="Patient Preview" 
                     class="w-full h-full object-cover" />
                <span class="absolute bottom-1 right-1 bg-black/60 backdrop-blur-xs text-[9px] text-white px-1.5 py-0.2 rounded-md">أنت</span>
            </div>
        </div>

        <!-- 🔹 5. Floating Quick Action (إرسال تقرير طبي) -->
        <div class="mt-auto relative z-20 px-4 pb-3 flex justify-center">
            <button type="button" data-nav="reports" class="bg-black/50 hover:bg-black/70 backdrop-blur-md border border-white/25 text-white px-4 py-2 rounded-full text-xs font-bold flex items-center gap-2 shadow-lg transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary">upload_file</span>
                <span>مشاركة تقرير طبي أثناء الكشف</span>
            </button>
        </div>

        <!-- 🔹 6. Bottom Floating Glassmorphic Control Dock (Stitch Spec) -->
        <div class="relative z-30 p-4 pt-2 bg-gradient-to-t from-black/90 via-black/60 to-transparent flex-shrink-0">
            <div class="bg-white/10 backdrop-blur-xl border border-white/20 rounded-3xl p-3 px-5 flex items-center justify-between shadow-2xl">
                
                <!-- كتم الصوت -->
                <button type="button" class="w-12 h-12 rounded-2xl ${isMuted ? 'bg-red-500/80 text-white' : 'bg-white/15 text-white hover:bg-white/25'} flex items-center justify-center transition-all active:scale-90 cursor-pointer" title="كتم الصوت">
                    <span class="material-symbols-outlined text-[22px]">${isMuted ? 'mic_off' : 'mic'}</span>
                </button>

                <!-- إغلاق الكاميرا -->
                <button type="button" class="w-12 h-12 rounded-2xl ${isVideoOff ? 'bg-red-500/80 text-white' : 'bg-white/15 text-white hover:bg-white/25'} flex items-center justify-center transition-all active:scale-90 cursor-pointer" title="الكاميرا">
                    <span class="material-symbols-outlined text-[22px]">${isVideoOff ? 'videocam_off' : 'videocam'}</span>
                </button>

                <!-- تبديل الكاميرا الخلفية/الأمامية -->
                <button type="button" class="w-12 h-12 rounded-2xl bg-white/15 text-white hover:bg-white/25 flex items-center justify-center transition-all active:scale-90 cursor-pointer" title="تبديل الكاميرا">
                    <span class="material-symbols-outlined text-[22px]">flip_camera_ios</span>
                </button>

                <!-- فتح شات المحادثة الجانبي -->
                <button type="button" data-nav="chat" class="w-12 h-12 rounded-2xl bg-white/15 text-white hover:bg-white/25 flex items-center justify-center transition-all active:scale-90 cursor-pointer" title="المحادثة">
                    <span class="material-symbols-outlined text-[22px]">chat</span>
                </button>

                <!-- زر إنهاء المكالمة الدائري الأحمر -->
                <button type="button" data-nav="appointments" class="w-14 h-14 rounded-full bg-red-600 hover:bg-red-700 active:scale-90 text-white flex items-center justify-center shadow-lg shadow-red-600/40 transition-all ml-1 cursor-pointer" title="إنهاء الاستشارة">
                    <span class="material-symbols-outlined text-[26px]">call_end</span>
                </button>

            </div>
        </div>

    </div>
    `;
};
