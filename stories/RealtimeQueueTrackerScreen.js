/**
 * ⏱️ RealtimeQueueTrackerScreen Component for Storybook
 * شاشة متابعة الطابور اللحظي للمريض داخل العيادة (SRS Section 2.4 & 2.5)
 */
export const createRealtimeQueueTrackerScreen = ({
    currentServing = '04',
    patientQueueNo = '06',
    estimatedMinutes = 15,
    doctorName = 'د. أحمد خليل',
    branchName = 'فرع المعادي'
} = {}) => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">طابور العيادة اللحظي</h1>
                    <p class="text-[10px] text-clinic-muted">${branchName} • ${doctorName}</p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                <span class="text-[10px] text-emerald-600 font-bold">محدث لحظياً</span>
            </div>
        </header>

        <!-- 🔹 3. Live Queue Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- الكارت الرئيسي: رقمك في الطابور وحالة الكشف -->
            <div class="bg-gradient-to-br from-clinic-primary via-clinic-primary to-blue-900 rounded-3xl p-6 text-white text-center shadow-lg space-y-3 relative overflow-hidden">
                <span class="text-xs text-blue-100 font-bold block">رقمك المسجل في تذكرة اليوم</span>
                <div class="w-20 h-20 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center mx-auto shadow-inner">
                    <span class="text-4xl font-black font-mono">#${patientQueueNo}</span>
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold">أمامك في الانتظار: <b class="text-amber-300 font-mono">مريضان فقط</b></h3>
                    <p class="text-[11px] text-blue-100">الوقت التقريبي المتبقي لدخولك: <b class="font-mono">~${estimatedMinutes} دقيقة</b></p>
                </div>
            </div>

            <!-- مؤشر التقدم الحي في الطابور -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h4 class="text-xs font-extrabold text-clinic-text">مراحل الكشف اليوم</h4>
                
                <div class="space-y-3 relative before:absolute before:right-3.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-clinic-border">
                    
                    <!-- مرحلة 1: المريض الحالي داخل الغرفة -->
                    <div class="flex items-center gap-3 relative z-10">
                        <span class="w-7 h-7 rounded-full bg-emerald-500 text-white font-mono text-xs font-black flex items-center justify-center shadow-xs">
                            ${currentServing}
                        </span>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text">المريض الحالي داخل غرفة الكشف</span>
                            <p class="text-[10px] text-emerald-600 font-bold">قيد الفحص الإكلينيكي الآن</p>
                        </div>
                    </div>

                    <!-- مرحلة 2: المريض التالي (تجهيز تمريض) -->
                    <div class="flex items-center gap-3 relative z-10">
                        <span class="w-7 h-7 rounded-full bg-amber-500 text-white font-mono text-xs font-black flex items-center justify-center shadow-xs">
                            05
                        </span>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text">المريض التالي (#05)</span>
                            <p class="text-[10px] text-amber-600 font-bold">تم قياس العلامات الحيوية وجاهز</p>
                        </div>
                    </div>

                    <!-- مرحلة 3: دورك أنت -->
                    <div class="flex items-center gap-3 relative z-10">
                        <span class="w-7 h-7 rounded-full bg-clinic-primary text-white font-mono text-xs font-black flex items-center justify-center shadow-xs">
                            ${patientQueueNo}
                        </span>
                        <div class="text-right">
                            <span class="text-xs font-black text-clinic-primary">دورك أنت (#${patientQueueNo})</span>
                            <p class="text-[10px] text-clinic-muted">يرجى التواجد بالقرب من باب العيادة</p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- بطاقة إرشادات الانتظار -->
            <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border text-xs text-clinic-muted space-y-1.5">
                <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">notifications_active</span>
                    <span>تنبيه عند اقتراب دورك</span>
                </div>
                <p class="text-[10px] leading-relaxed">
                    سيصدر هاتفك رنيناً واهتزازاً فور قيام الطبيب أو السكرتارية بالنداء على رقمك.
                </p>
            </div>

        </div>

    </div>
    `;
};
