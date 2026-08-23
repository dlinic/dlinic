/**
 * 🚨 EmergencySOSScreen Component for Storybook
 * شاشة طوارئ القلب والإسعاف الفوري والدعم العاجل (Screen 14)
 */
export const createEmergencySOSScreen = ({
    doctorPhone = '01000000000',
    ambulanceNumber = '123'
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-red-600 dark:text-red-400">طوارئ القلب والدعم العاجل</h1>
                    <p class="text-[10px] text-clinic-muted">خط الاتصال السريع والإسعافات الأولية</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center font-bold text-xs">
                <span class="material-symbols-outlined text-[18px]">emergency</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Screen Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- زر الاتصال بالإسعاف (123) بتصميم متناسق -->
            <a href="tel:${ambulanceNumber}" class="w-full bg-red-600 hover:bg-red-700 text-white rounded-2xl p-4 shadow-md flex items-center justify-between transition-colors">
                <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[26px]">call</span>
                </div>
                <div class="text-right flex-1 mr-3">
                    <span class="text-[10px] font-bold text-red-100 block">اتصال فوري ومجاني</span>
                    <h2 class="text-base font-extrabold tracking-tight">إسعاف الطوارئ (${ambulanceNumber})</h2>
                </div>
                <span class="material-symbols-outlined text-[20px]">chevron_left</span>
            </a>

            <!-- طبيب الطوارئ المناوب بالعيادة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-clinic-success animate-pulse"></span>
                        <span class="text-[10px] font-bold text-clinic-success bg-clinic-success-light px-2 py-0.5 rounded-full border border-clinic-success/20">متاح للحالات الحرجة</span>
                    </div>
                    <span class="text-xs font-bold text-clinic-text">طبيب الطوارئ بالعيادة</span>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <a href="tel:${doctorPhone}" class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors">
                        <span class="material-symbols-outlined text-[15px]">call</span>
                        <span>اتصال مباشر</span>
                    </a>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">د. أحمد خليل (مناوب الطوارئ)</h3>
                        <p class="text-[10px] text-clinic-muted font-mono" dir="ltr">${doctorPhone}</p>
                    </div>
                </div>
            </div>

            <!-- أقرب مستشفى رعاية مركزة للقلب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <h3 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">local_hospital</span>
                    أقرب مستشفى ورعاية قلب مركزة
                </h3>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1.5">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-clinic-primary font-bold">يبعد 3.2 كم (8 دقائق)</span>
                        <h4 class="font-bold text-clinic-text">مستشفى دار الفؤاد (طوارئ 24/7)</h4>
                    </div>
                    <p class="text-[10px] text-clinic-muted">طريق النصر، المعادي • مجهز بقسطرة فورية</p>
                    
                    <button type="button" class="w-full py-2 rounded-lg bg-clinic-card hover:bg-clinic-primary hover:text-white text-clinic-primary border border-clinic-border text-xs font-bold flex items-center justify-center gap-1 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">directions</span>
                        <span>الاتجاهات على خرائط Google</span>
                    </button>
                </div>
            </div>

            <!-- إرشادات الإسعافات الأولية -->
            <div class="bg-clinic-warning-light border border-clinic-warning/20 rounded-2xl p-3.5 space-y-2">
                <div class="flex items-center gap-1.5 text-clinic-warning font-bold text-xs">
                    <span class="material-symbols-outlined text-[18px]">medical_information</span>
                    <span>إسعافات أولية عند الشعور بألم حاد بالصدر:</span>
                </div>

                <ul class="text-[11px] text-clinic-text space-y-1 list-disc list-inside leading-relaxed text-right">
                    <li>اجلس في وضع مريح نصف مستلقٍ فوراً وتجنب المجهود.</li>
                    <li>قم بفك الملابس الضيقة حول الرقبة والصدر للمساعدة على التنفس.</li>
                    <li>تناول دواء النيتروجلسرين تحت اللسان إذا كان موصوفاً لك.</li>
                    <li>امضغ قرص أسبرين أطفال (300mg) عند عدم وجود حساسية.</li>
                </ul>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Active on SOS/Help) -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="text-[9px]">التنبيهات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
