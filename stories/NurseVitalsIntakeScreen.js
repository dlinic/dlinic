/**
 * 🩺 NurseVitalsIntakeScreen Component for Storybook
 * شاشة التمريض لتسجيل العلامات الحيوية للمريض قبل دخول الكشف (SRS Section 0.2 & 2.11)
 */
export const createNurseVitalsIntakeScreen = ({
    patientName = 'محمد عبد الله محمود',
    queueNumber = '05'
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
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">vital_signs</span>
                </div>
                <div>
                    <h1 class="text-xs font-black text-clinic-text">التمريض (Nursing Intake)</h1>
                    <p class="text-[10px] text-clinic-muted">تسجيل المؤشرات الحيوية الأولية</p>
                </div>
            </div>

            <button type="button" data-nav="auth_welcome" class="w-8 h-8 rounded-full bg-rose-500/10 text-rose-600 flex items-center justify-center hover:bg-rose-500/20" title="خروج">
                <span class="material-symbols-outlined text-[18px]">logout</span>
            </button>
        </header>

        <!-- 🔹 3. Vitals Input Form -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- Patient Selected Header -->
            <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary font-mono text-xs font-black flex items-center justify-center">#${queueNumber}</span>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">${patientName}</h3>
                        <span class="text-[10px] text-clinic-muted">ملف #8472 • بالانتظار</span>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600">حاضر بالعيادة</span>
            </div>

            <!-- Vitals Form Grid -->
            <div class="space-y-3">
                <h4 class="text-xs font-extrabold text-clinic-text px-1">تسجيل القياسات السريرية:</h4>

                <!-- Blood Pressure (ضغط الدم) -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-2">
                    <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-sky-500">speed</span>
                        <span>ضغط الدم (Systolic / Diastolic mmHg) *</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" value="120" placeholder="الانقباضي (120)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary text-center">
                        <input type="number" value="80" placeholder="الانبساطي (80)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary text-center">
                    </div>
                </div>

                <!-- Heart Rate & Body Temp (النبض والحرارة) -->
                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-1.5">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-rose-500">favorite</span>
                            <span>النبض (bpm)</span>
                        </label>
                        <input type="number" value="74" placeholder="72" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text text-center">
                    </div>

                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-1.5">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-amber-500">thermostat</span>
                            <span>الحرارة (°C)</span>
                        </label>
                        <input type="number" step="0.1" value="36.8" placeholder="37.0" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text text-center">
                    </div>
                </div>

                <!-- Blood Glucose & Weight (السكر والوزن) -->
                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-1.5">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-purple-500">water_drop</span>
                            <span>السكر العشوائي (mg/dL)</span>
                        </label>
                        <input type="number" value="115" placeholder="110" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text text-center">
                    </div>

                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-1.5">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-emerald-500">scale</span>
                            <span>الوزن (kg)</span>
                        </label>
                        <input type="number" value="82" placeholder="80" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text text-center">
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 Sticky Action Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="staff_dashboard" class="w-full py-3 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>حفظ القياسات وتجهيز المريض لدخول الطبيب</span>
            </button>
        </div>

    </div>
    `;
};
