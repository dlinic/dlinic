/**
 * 📝 DoctorRxBuilderScreen Component for Storybook
 * شاشة كتابة وتحرير الروشتة الطبية الإلكترونية من قِبل الطبيب (SRS Section 2.5)
 */
export const createDoctorRxBuilderScreen = ({
    patientName = 'محمد عبد الله محمود',
    patientAge = '45 سنة',
    patientFileNo = '#8472'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تحرير روشتة طبية</h1>
                    <p class="text-[10px] text-clinic-muted">${patientName} (${patientFileNo})</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">prescriptions</span>
            </div>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- التشخيص الطبي (Diagnosis) -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">stethoscope</span>
                    <span>التشخيص الطبي للحالة *</span>
                </label>
                <input type="text" 
                    value="ارتفاع ضغط الدم من الدرجة الأولى + إجهاد عضلة القلب" 
                    placeholder="اكتب التشخيص الإكلينيكي..." 
                    class="w-full bg-clinic-card border border-clinic-border rounded-2xl p-3 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary shadow-xs">
            </div>

            <!-- قائمة الأدوية الموصوفة (Prescribed Rx) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">medication</span>
                        <span>الأدوية والجرعات</span>
                    </label>
                    <button type="button" class="text-[11px] font-bold text-clinic-primary flex items-center gap-0.5 hover:underline">
                        <span class="material-symbols-outlined text-[14px]">add_circle</span>
                        <span>إضافة دواء</span>
                    </button>
                </div>

                <!-- دواء 1 -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-clinic-text" dir="ltr">Concor 5mg</span>
                        <button type="button" class="text-rose-500 hover:text-rose-600">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                        <div class="bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                            الجرعة: <b class="text-clinic-text">قرص واحد صباحاً</b>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                            المدة: <b class="text-clinic-text">لمدة 30 يوماً</b>
                        </div>
                    </div>
                </div>

                <!-- دواء 2 -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-clinic-text" dir="ltr">Plavix 75mg</span>
                        <button type="button" class="text-rose-500 hover:text-rose-600">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                        <div class="bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                            الجرعة: <b class="text-clinic-text">قرص واحد بعد الغداء</b>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                            المدة: <b class="text-clinic-text">مستمر حتى المراجعة</b>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الفحوصات والتحاليل المطلوبة (Lab & ECG Orders) -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">biotech</span>
                    <span>الفحوصات المطلوبة قبل الكشف القادم:</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-clinic-card border-2 border-clinic-primary/40 text-xs font-bold">
                        <input type="checkbox" checked class="w-3.5 h-3.5 text-clinic-primary rounded">
                        <span>رسم قلب (ECG)</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-clinic-card border-2 border-clinic-primary/40 text-xs font-bold">
                        <input type="checkbox" checked class="w-3.5 h-3.5 text-clinic-primary rounded">
                        <span>دهون الدم (Lipid)</span>
                    </label>
                </div>
            </div>

            <!-- ميعاد الاستشارة القادمة -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text">ميعاد الاستشارة والمتابعة القادمة</label>
                <div class="bg-clinic-card p-2.5 rounded-xl border border-clinic-border flex items-center justify-between text-xs">
                    <span class="text-clinic-muted font-bold">استشارة مجانية بعد:</span>
                    <span class="font-bold text-clinic-primary">أسبوعين (14 يوماً)</span>
                </div>
            </div>

        </div>

        <!-- 🔹 Sticky Approve Action -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="staff_dashboard" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">verified</span>
                <span>اعتماد الروشتة وإرسالها للمريض واتساب</span>
            </button>
        </div>

    </div>
    `;
};
