/**
 * 🎬 UploadClinicStoryScreen Component for Storybook
 * شاشة رفع وإدارة فيديوهات وستوري العيادة القصيرة (SRS Section 2.9)
 */
export const createUploadClinicStoryScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">فيديوهات وستوري العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">رفع فيديو تثقيفي 60 ثانية (SRS 2.9)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">video_library</span>
            </button>
        </header>

        <!-- 🔹 3. Upload & Active Stories Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- تنبيه سياسة النظام (SRS 2.9) -->
            <div class="bg-clinic-primary-soft/60 border border-clinic-primary/30 rounded-2xl p-3 text-xs text-clinic-text space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-clinic-primary">
                    <span class="material-symbols-outlined text-[16px]">info</span>
                    <span>قواعد نشر فيديوهات العيادة:</span>
                </div>
                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    • الحد الأقصى: 3 فيديوهات نشطة خلال 7 أيام.<br>
                    • الحد الأقصى لمدة الفيديو: 60 ثانية.<br>
                    • يتم حذف الفيديو تلقائياً بعد مرور 7 أيام من النشر.
                </p>
            </div>

            <!-- عداد الفيديوهات النشطة (2 من 3) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">الفيديوهات النشطة حالياً</h3>
                    <span class="text-[10px] text-clinic-muted">متبقي لك فيديو واحد هذا الأسبوع</span>
                </div>
                <span class="text-xs font-black text-clinic-primary font-mono bg-clinic-primary-soft px-2.5 py-1 rounded-xl">2 / 3 فيديوهات</span>
            </div>

            <!-- منطقة رفع الفيديو -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-dashed border-clinic-primary/50 text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[28px]">upload_file</span>
                </div>
                <h4 class="text-xs font-bold text-clinic-text">اختر ملف الفيديو من جهازك</h4>
                <p class="text-[10px] text-clinic-muted">MP4, MOV (بحد أقصى 50MB و 60 ثانية)</p>
                <button type="button" class="mt-1 px-4 py-2 rounded-xl bg-clinic-primary text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs hover:bg-clinic-primary-hover transition-colors">
                    <span class="material-symbols-outlined text-[16px]">add_circle</span>
                    <span>تحديد الفيديو</span>
                </button>
            </div>

            <!-- خيارات النشر -->
            <div class="space-y-2.5">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">عنوان أو وصف الفيديو</label>
                    <input type="text" placeholder="مثال: نصيحة د. أحمد لتجنب إجهاد عضلة القلب..." class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">الفرع المستهدف (اختياري)</label>
                    <select class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text">
                        <option>جميع فروع العيادة</option>
                        <option>فرع المعادي (الرئيسي)</option>
                        <option>فرع التجمع الخامس</option>
                    </select>
                </div>
            </div>

            <!-- زر النشر النهائي -->
            <button type="button" class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">publish</span>
                <span>نشر الفيديو للمرضى (صلاحية 7 أيام)</span>
            </button>

        </div>

    </div>
    `;
};
