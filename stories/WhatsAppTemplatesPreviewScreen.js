/**
 * 📲 WhatsAppTemplatesPreviewScreen Component for Storybook
 * شاشة معاينة قوالب رسائل الواتساب التلقائية للعيادة (SRS Section 2.11)
 */
export const createWhatsAppTemplatesPreviewScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">قوالب رسائل الواتساب</h1>
                    <p class="text-[10px] text-clinic-muted">الإشعارات التلقائية للمرضى (SRS 2.11)</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">chat</span>
            </div>
        </header>

        <!-- 🔹 3. WhatsApp Templates Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-xs text-clinic-text space-y-1">
                <span class="font-bold text-emerald-700 dark:text-emerald-400 block">واتساب رسمي معتمد (WhatsApp Business API)</span>
                <p class="text-[10px] text-clinic-muted">تُرسل هذه الرسائل تلقائياً لرقم هاتف المريض عند كل إجراء.</p>
            </div>

            <!-- القوالب -->
            <div class="space-y-3">
                
                <!-- قالب 1: تأكيد الحجز -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-clinic-text">1. قالب تأكيد الحجز والتذكرة</span>
                        <span class="text-[9px] font-bold text-emerald-600 bg-emerald-500/10 px-2 py-0.5 rounded-full">تلقائي فوري</span>
                    </div>
                    <div class="bg-[#E7FFDB] dark:bg-emerald-950/40 p-3 rounded-2xl border border-emerald-500/20 text-xs text-slate-800 dark:text-emerald-100 font-sans space-y-1.5 text-right">
                        <p class="font-bold">مرحباً محمد عبد الله 👋</p>
                        <p class="text-[11px] leading-relaxed">
                            تم تأكيد حجز موعدك بنجاح لدى <b>عيادة د. أحمد خليل</b>.<br>
                            📅 <b>الموعد:</b> الخميس 28 أغسطس - 06:30 م<br>
                            📍 <b>الفرع:</b> المعادي (برج الأطباء)<br>
                            🎫 <b>تذكرتك ورقم الطابور:</b> <a href="#" class="text-clinic-primary underline">clinic.app/t/CL-94218</a>
                        </p>
                    </div>
                </div>

                <!-- قالب 2: الروشتة الإلكترونية -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-clinic-text">2. قالب الروشتة وتعليمات الأدوية</span>
                        <span class="text-[9px] font-bold text-blue-600 bg-blue-500/10 px-2 py-0.5 rounded-full">بعد انتهاء الكشف</span>
                    </div>
                    <div class="bg-[#E7FFDB] dark:bg-emerald-950/40 p-3 rounded-2xl border border-emerald-500/20 text-xs text-slate-800 dark:text-emerald-100 font-sans space-y-1.5 text-right">
                        <p class="font-bold">ألف سلامة عليك أ. محمد 🩺</p>
                        <p class="text-[11px] leading-relaxed">
                            حرر لك د. أحمد خليل الروشتة الطبية ومواعيد الجرعات.<br>
                            📄 <b>تحميل الروشتة PDF:</b> <a href="#" class="text-clinic-primary underline">clinic.app/rx/8472-aug</a><br>
                            💊 <b>لطلب توصيل الأدوية لصيدليتك:</b> اضغط على الرابط أعلاه.
                        </p>
                    </div>
                </div>

                <!-- قالب 3: تذكير قبل 24 ساعة -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-clinic-text">3. قالب التذكير بالموعد</span>
                        <span class="text-[9px] font-bold text-amber-600 bg-amber-500/10 px-2 py-0.5 rounded-full">قبل 24 ساعة</span>
                    </div>
                    <div class="bg-[#E7FFDB] dark:bg-emerald-950/40 p-3 rounded-2xl border border-emerald-500/20 text-xs text-slate-800 dark:text-emerald-100 font-sans space-y-1.5 text-right">
                        <p class="text-[11px] leading-relaxed">
                            ⏰ نذكرك بموعد استشارتك غداً في تمام الساعة 06:30 م بفرع المعادي.<br>
                            لتعديل الموعد أو الاعتذار: <a href="#" class="text-clinic-primary underline">clinic.app/reschedule</a>
                        </p>
                    </div>
                </div>

            </div>

        </div>

    </div>
    `;
};
