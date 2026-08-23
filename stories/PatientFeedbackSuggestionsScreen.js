/**
 * 📝 PatientFeedbackSuggestionsScreen Component for Storybook
 * استبيان ملاحظات ومقترحات المريض على تجربة العيادة والخدمة (بدون تقييمات نجوم للطبيب)
 */
export const createPatientFeedbackSuggestionsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">ملاحظات ومقترحات المريض</h1>
                    <p class="text-[10px] text-clinic-muted">لتحسين جودة الخدمة بالعيادة</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">rate_review</span>
            </div>
        </header>

        <!-- 🔹 3. Feedback Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="bg-clinic-primary-soft/60 border border-clinic-primary/20 rounded-2xl p-3.5 text-xs text-clinic-text space-y-1">
                <h3 class="font-bold text-clinic-primary flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">volunteer_activism</span>
                    <span>رأيك يهمنا لتطوير خدمات العيادة</span>
                </h3>
                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    يسعى د. أحمد خليل وفريق العمل لتقديم أعلى مستوى من الرعاية الطبية والراحة لمرضانا الكرام.
                </p>
            </div>

            <!-- بطاقة جوانب الزيارة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h4 class="text-xs font-bold text-clinic-text">انطباعك عن زيارة اليوم:</h4>
                
                <!-- عنصر 1: دقة المواعيد -->
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg-subtle">
                    <span class="text-xs font-bold text-clinic-text">دقة المواعيد والانتظار</span>
                    <div class="flex items-center gap-1 text-xs">
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-primary text-white font-bold">ممتازة</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted">جيدة</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted">تحتاج تحسين</button>
                    </div>
                </div>

                <!-- عنصر 2: نظافة وهدوء العيادة -->
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg-subtle">
                    <span class="text-xs font-bold text-clinic-text">نظافة وراحة العيادة</span>
                    <div class="flex items-center gap-1 text-xs">
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-primary text-white font-bold">ممتازة</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted">جيدة</button>
                    </div>
                </div>

                <!-- عنصر 3: تعاون الاستقبال والتمريض -->
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg-subtle">
                    <span class="text-xs font-bold text-clinic-text">تعامل طاقم الاستقبال والتمريض</span>
                    <div class="flex items-center gap-1 text-xs">
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-primary text-white font-bold">متعاون جداً</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted">جيد</button>
                    </div>
                </div>
            </div>

            <!-- حقل كتابة الملاحظات والمقترحات -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text">أي مقترحات إضافية لتحسين تجربتك؟</label>
                <textarea rows="4" placeholder="اكتب ملاحظاتك أو أي اقتراحات تسعدنا لتطوير خدمات العيادة..." class="w-full bg-clinic-card border border-clinic-border rounded-2xl p-3 text-xs text-clinic-text focus:ring-2 focus:ring-clinic-primary resize-none"></textarea>
            </div>

            <!-- زر الإرسال -->
            <button type="button" data-nav="home" class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">send</span>
                <span>إرسال الملاحظات لإدارة العيادة</span>
            </button>

        </div>

    </div>
    `;
};
