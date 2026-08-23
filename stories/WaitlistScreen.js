/**
 * ⏳ WaitlistScreen Component for Storybook
 * شاشة الانضمام لقائمة الانتظار الذكية المعتمدة من مواصفات Stitch (Screen 5)
 */
export const createWaitlistScreen = ({
    selectedBranch = '1',
    selectedDay = 'any',
    selectedPeriod = 'evening',
    isEmergency = false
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
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">قائمة الانتظار الذكية</h1>
                    <p class="text-[10px] text-clinic-muted">تنبيه فوري عند توفر موعد شاغر</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28">

            <!-- بطاقة التوضيح والإرشاد -->
            <div class="bg-clinic-primary-light/70 border border-clinic-primary/20 rounded-2xl p-4 flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                    <span class="material-symbols-outlined text-[20px]">notifications_active</span>
                </div>
                <div class="text-right">
                    <h4 class="text-xs font-bold text-clinic-text mb-1">خدمة التنبيه التلقائي للمواعيد</h4>
                    <p class="text-[11px] text-clinic-muted leading-relaxed">
                        في حال امتلاء المواعيد، سجل رغبتك وسيقوم النظام بتنبيهك تلقائياً فور قيام أي مريض بإلغاء موعده أو فتح فترات إضافية.
                    </p>
                </div>
            </div>

            <!-- نموذج البيانات (Waitlist Form) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-4 text-right">
                
                <!-- 1. اختيار الفرع -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">location_on</span>
                        اختر الفرع المفضل
                    </label>
                    <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-clinic-text focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary font-medium">
                        <option value="1" ${selectedBranch === '1' ? 'selected' : ''}>الفرع الرئيسي - المعادي (شارع النصر)</option>
                        <option value="2" ${selectedBranch === '2' ? 'selected' : ''}>فرع التجمع الخامس (ميديكال بارك بريمير)</option>
                        <option value="3" ${selectedBranch === '3' ? 'selected' : ''}>فرع مصر الجديدة (شارع المرغني)</option>
                    </select>
                </div>

                <!-- 2. الأيام المفضلة (Chips) -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">calendar_month</span>
                        الأيام المناسبة لك
                    </label>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all ${
                            selectedDay === 'any' 
                            ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' 
                            : 'bg-clinic-bg-subtle border-clinic-border text-clinic-text hover:border-clinic-primary/40'
                        }">أي يوم متاح</button>
                        
                        <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-medium border bg-clinic-bg-subtle border-clinic-border text-clinic-text hover:border-clinic-primary/40">السبت</button>
                        <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-medium border bg-clinic-bg-subtle border-clinic-border text-clinic-text hover:border-clinic-primary/40">الإثنين</button>
                        <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-medium border bg-clinic-bg-subtle border-clinic-border text-clinic-text hover:border-clinic-primary/40">الأربعاء</button>
                        <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-medium border bg-clinic-bg-subtle border-clinic-border text-clinic-text hover:border-clinic-primary/40">الخميس</button>
                    </div>
                </div>

                <!-- 3. الفترة الزمنية المفضلة -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
                        الفترة الزمنية المفضلة
                    </label>
                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                            <input type="radio" name="time_window" value="morning" ${selectedPeriod === 'morning' ? 'checked' : ''} class="text-clinic-primary focus:ring-clinic-primary">
                            <span class="text-xs text-clinic-text font-medium">الفترة الصباحية (09:00 ص - 02:00 ظ)</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                            <input type="radio" name="time_window" value="evening" ${selectedPeriod === 'evening' ? 'checked' : ''} class="text-clinic-primary focus:ring-clinic-primary">
                            <span class="text-xs text-clinic-text font-medium">الفترة المسائية (04:00 م - 09:00 م)</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                            <input type="radio" name="time_window" value="any" ${selectedPeriod === 'any' ? 'checked' : ''} class="text-clinic-primary focus:ring-clinic-primary">
                            <span class="text-xs text-clinic-text font-medium">أي وقت متاح (الأسرع)</span>
                        </label>
                    </div>
                </div>

                <!-- 4. سبب الزيارة أو تفاصيل الحالة -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">clinical_notes</span>
                        سبب الزيارة أو تفاصيل الحالة (اختياري)
                    </label>
                    <textarea rows="2" 
                        placeholder="وضح أي أعراض أو سبب طلب الموعد لمساعدة الفريق الطبي..." 
                        class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-clinic-text placeholder:text-clinic-muted/50 focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary resize-none"></textarea>
                </div>

                <!-- 5. خانة الحالة العاجلة -->
                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 cursor-pointer">
                    <input type="checkbox" ${isEmergency ? 'checked' : ''} class="mt-0.5 rounded text-amber-600 focus:ring-amber-500">
                    <div class="text-right">
                        <span class="text-xs font-bold text-amber-700 dark:text-amber-400 block">حالة عاجلة تتطلب أقرب موعد</span>
                        <span class="text-[10px] text-amber-800/80 dark:text-amber-300/80">سيتم إعطاء الأولوية لطلبك في جدول الإلغاءات الطارئة.</span>
                    </div>
                </label>

            </div>

        </div>

        <!-- 🔹 4. Bottom Fixed Action Bar -->
        <div class="absolute bottom-0 inset-x-0 z-50 bg-clinic-card/95 backdrop-blur-md p-4 border-t border-clinic-border shadow-lg rounded-t-3xl">
            <button type="button" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                <span class="material-symbols-outlined text-[19px]">notifications_active</span>
                <span>تأكيد الانضمام لقائمة الانتظار</span>
            </button>
        </div>

    </div>
    `;
};
