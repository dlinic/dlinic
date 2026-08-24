/**
 * 📱 DoctorContentStoriesScreen Component for Storybook
 * شاشة إدارة محتوى التطبيق، المقالات، الفيديوهات ونقاط التثقيف (Content & Media Management)
 */
export const createDoctorContentStoriesScreen = () => {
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">إدارة محتوى التطبيق والميديا</h1>
                    <p class="text-[10px] text-clinic-muted">نصيحة اليوم، الاستوريز والمقالات الطبية</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>إضافة</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- 1. نصيحة اليوم الحالية الظاهرة بالهوم -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">tips_and_updates</span>
                        <span>نصيحة اليوم للمرضى (Daily Tip)</span>
                    </span>
                    <span class="text-[9px] px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 font-bold">معروضة الآن</span>
                </div>

                <div class="p-3 rounded-xl bg-clinic-bg border border-clinic-border text-xs leading-relaxed text-clinic-text">
                    "تجنب تناول المشروبات التي تحتوي على الكافيين قبل قياس ضغط الدم بنصف ساعة على الأقل للحصول على قراءة دقيقة."
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" class="px-3 py-1 rounded-xl bg-clinic-primary-light text-clinic-primary text-[10px] font-bold border border-clinic-primary/20 hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer">
                        تعديل النصيحة
                    </button>
                </div>
            </div>

            <!-- 2. فيديوهات واستوري العيادة (Reels & Stories) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">video_library</span>
                        <span>فيديوهات واستوري الطبيب</span>
                    </span>
                    <span class="text-[10px] text-clinic-muted font-bold">3 فيديوهات</span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="relative h-28 rounded-xl overflow-hidden border border-clinic-border bg-slate-900 group">
                        <img src="https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=200&auto=format&fit=crop&q=80" class="w-full h-full object-cover opacity-80" alt="Video">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex flex-col justify-between p-1.5">
                            <span class="self-end px-1.5 py-0.2 rounded-md bg-rose-600 text-white text-[7px] font-bold">0:45</span>
                            <span class="text-[9px] font-bold text-white leading-tight truncate">أخطاء قياس الضغط</span>
                        </div>
                    </div>

                    <div class="relative h-28 rounded-xl overflow-hidden border border-clinic-border bg-slate-900 group">
                        <img src="https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=200&auto=format&fit=crop&q=80" class="w-full h-full object-cover opacity-80" alt="Video">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex flex-col justify-between p-1.5">
                            <span class="self-end px-1.5 py-0.2 rounded-md bg-rose-600 text-white text-[7px] font-bold">1:20</span>
                            <span class="text-[9px] font-bold text-white leading-tight truncate">قسطرة القلب العلاجية</span>
                        </div>
                    </div>

                    <!-- زر رفع فيديو جديد -->
                    <button type="button" class="h-28 rounded-xl border-2 border-dashed border-clinic-primary/40 bg-clinic-primary/[0.03] flex flex-col items-center justify-center gap-1 text-clinic-primary hover:bg-clinic-primary-light transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[24px]">cloud_upload</span>
                        <span class="text-[9px] font-bold">رفع فيديو</span>
                    </button>
                </div>
            </div>

            <!-- 3. المقالات والتثقيف الصحي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">menu_book</span>
                        <span>المقالات المنشورة بالتطبيق</span>
                    </span>
                    <button type="button" class="text-[10px] font-bold text-clinic-primary hover:underline">+ مقال جديد</button>
                </div>

                <div class="space-y-2">
                    <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border flex items-center justify-between">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-clinic-text truncate">العلامات المبكرة لقصور الشرايين التاجية</h4>
                            <span class="text-[9px] text-clinic-muted">نُشر قبل 3 أيام • 1,240 قراءة</span>
                        </div>
                        <button class="text-clinic-muted hover:text-clinic-primary">
                            <span class="material-symbols-outlined text-[16px]">edit</span>
                        </button>
                    </div>

                    <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border flex items-center justify-between">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-clinic-text truncate">الدليل الغذائي المتكامل لمرضى الضغط</h4>
                            <span class="text-[9px] text-clinic-muted">نُشر قبل أسبوعين • 3,110 قراءة</span>
                        </div>
                        <button class="text-clinic-muted hover:text-clinic-primary">
                            <span class="material-symbols-outlined text-[16px]">edit</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Save -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>حفظ وتحديث المحتوى في التطبيق</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
