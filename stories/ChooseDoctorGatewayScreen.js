/**
 * 🏥 ChooseDoctorGatewayScreen Component for Storybook
 * شاشة اختيار الطبيب أو مسح كود الـ QR قبل الدخول للتطبيق الرئيسي
 */
export const createChooseDoctorGatewayScreen = ({
    selectedDoctorId = '1'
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
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[20px]">hub</span>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">بوابة العيادات والأطباء</h1>
                    <p class="text-[9px] text-clinic-muted">اختر عيادة الطبيب لبدء الجلسة</p>
                </div>
            </div>

            <!-- زر مسح QR لإضافة طبيب جديد فورا -->
            <button type="button" data-nav="scan_workspace_qr" title="مسح QR كود لإضافة طبيب جديد" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-bold flex items-center gap-1 shadow-xs transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">qr_code_scanner</span>
                <span>مسح كود QR</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Doctor Selection Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <!-- رسالة ترحيبية وتوجيه -->
            <div class="bg-gradient-to-l from-clinic-primary/[0.08] via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/20 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text">أهلاً بك يا محمد 👋</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary">3 أطباء مسجلين</span>
                </div>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    اختر الطبيب الذي ترغب في متابعة رعايتك الطبية معه الآن، أو قم بمسح كود الـ QR لإضافة طبيب جديد لحسابك.
                </p>
            </div>

            <!-- قائمة الأطباء المسجلين (Doctor Selection Cards) -->
            <div class="space-y-2.5 pt-1" id="gateway-doctors-list">
                
                <!-- 🩺 دكتور 1: د. أحمد خليل (قلب وأوعية دموية - النشط) -->
                <label data-doctor-id="1" class="gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary shadow-xs cursor-pointer transition-all hover:bg-clinic-primary/[0.02]">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="gateway_doctor" value="1" checked class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="relative w-12 h-12 rounded-2xl overflow-hidden border-2 border-clinic-primary shrink-0 shadow-2xs">
                                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=120&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-full h-full object-cover" />
                                <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-black text-clinic-text truncate">د. أحمد خليل</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                    <span class="px-1.5 py-0.2 rounded-md bg-clinic-primary-soft text-clinic-primary text-[8px] font-bold">آخر زيارة</span>
                                </div>
                                <p class="text-[10px] text-clinic-primary font-bold truncate mt-0.5">استشاري أمراض القلب والأوعية الدموية</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #8472</span>
                                    <span>•</span>
                                    <span class="text-clinic-success font-bold">عيادة المعادي والتجمع</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

                <!-- 🩺 دكتور 2: د. طارق السعيد (استشاري جراحة المسالك البولية) -->
                <label data-doctor-id="2" class="gateway-doctor-card block bg-clinic-card hover:bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border shadow-2xs cursor-pointer transition-all opacity-85 hover:opacity-100">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="gateway_doctor" value="2" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-500/20 shadow-2xs font-bold">
                                <span class="material-symbols-outlined text-[24px]">water_drop</span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. طارق السعيد</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">استشاري جراحة الكلى والمسالك البولية</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #5120</span>
                                    <span>•</span>
                                    <span>فرع المهندسين</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

                <!-- 🩺 دكتور 3: د. سارة عثمان (استشاري طب وجراحة الأطفال) -->
                <label data-doctor-id="3" class="gateway-doctor-card block bg-clinic-card hover:bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border shadow-2xs cursor-pointer transition-all opacity-85 hover:opacity-100">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="gateway_doctor" value="3" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-teal-500/10 text-teal-600 flex items-center justify-center shrink-0 border border-teal-500/20 shadow-2xs font-bold">
                                <span class="material-symbols-outlined text-[24px]">child_care</span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. سارة عثمان</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">استشاري طب وجراحة الأطفال والرضع</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #3190</span>
                                    <span>•</span>
                                    <span>فرع التجمع الخامس</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

            </div>

            <!-- زر سريع لمسح QR كود لإضافة طبيب جديد -->
            <button type="button" data-nav="scan_workspace_qr" class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light border border-dashed border-clinic-primary/40 text-clinic-primary text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs active:scale-98 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                <span>مسح كود QR لإضافة طبيب أو عيادة جديدة</span>
            </button>

        </div>

        <!-- 🔹 4. Sticky Action Bottom Bar (دخول للعيادة المحددة) -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-4 z-40 shadow-lg flex flex-col gap-1.5">
            <button type="button" data-nav="home" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>متابعة والدخول إلى عيادة الطبيب المحدد</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            </button>
            <p class="text-[9px] text-clinic-muted text-center font-medium">يمكنك التبديل بين الأطباء في أي وقت من التطبيق</p>
        </div>

    </div>
    `;
};
