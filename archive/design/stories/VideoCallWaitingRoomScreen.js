/**
 * 📹 VideoCallWaitingRoomScreen Component for Storybook
 * صالة انتظار استشارة الفيديو وفحص الكاميرا والمايك (SRS Section 2.7)
 */
export const createVideoCallWaitingRoomScreen = () => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Header Bar -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">صالة انتظار الاستشارة المرئية</h1>
                    <p class="text-[10px] text-clinic-muted">فحص الأجهزة قبل الانضمام (SRS 2.7)</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-sky-500/10 text-sky-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">videocam</span>
            </div>
        </header>

        <!-- 🔹 3. Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كاميرا المعاينة الذاتية (Camera Preview Frame) -->
            <div class="relative h-48 w-full bg-slate-900 rounded-3xl overflow-hidden border-2 border-clinic-primary shadow-md flex flex-col items-center justify-center text-center">
                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&auto=format&fit=crop&q=80" alt="معاينة المريض" class="w-full h-full object-cover opacity-80" />
                <div class="absolute bottom-3 inset-x-3 flex items-center justify-between bg-black/60 backdrop-blur-md rounded-2xl p-2 px-3 text-white text-xs">
                    <div class="flex items-center gap-1.5 font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="text-[10px]">الكاميرا والمايك يعملان بشكل مثالي</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-white">mic</span>
                        <span class="material-symbols-outlined text-[16px] text-white">videocam</span>
                    </div>
                </div>
            </div>

            <!-- كارت حالة تواجد الطبيب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center gap-3">
                    <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-12 h-12 rounded-xl object-cover border border-clinic-primary/30" />
                    <div>
                        <div class="flex items-center gap-1">
                            <h3 class="text-xs font-bold text-clinic-text">د. أحمد خليل</h3>
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                        </div>
                        <p class="text-[10px] text-clinic-muted mt-0.5">استشاري القلب والقسطرة التداخلية</p>
                        <span class="text-[10px] text-emerald-600 font-bold">متصل ومستعد لبدء الجلسة</span>
                    </div>
                </div>
            </div>

            <!-- إرشادات الاستشارة الطبية -->
            <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border space-y-2 text-xs">
                <h4 class="font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">checklist</span>
                    <span>تجهيزات موصى بها قبل البدء:</span>
                </h4>
                <ul class="text-[11px] text-clinic-muted space-y-1.5 list-disc list-inside">
                    <li>التواجد في مكان هادئ وذي إضاءة جيدة.</li>
                    <li>إحضار أحدث قراءة لضغط الدم ونبض القلب المسجلة.</li>
                    <li>تجهيز صور التحاليل أو الروشتات السابقة لعرضها أثناء المكالمة.</li>
                </ul>
            </div>

        </div>

        <!-- 🔹 Sticky Join Action -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="video" class="w-full py-3 px-4 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">video_call</span>
                <span>الانضمام للمكالمة المرئية الآن (Join Room)</span>
            </button>
        </div>

    </div>
    `;
};
