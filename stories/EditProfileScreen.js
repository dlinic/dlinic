/**
 * 👤 EditProfileScreen Component for Storybook
 * شاشة تعديل البيانات الشخصية والصحية للمريض (Screen 20)
 */
export const createEditProfileScreen = ({
    patientName = 'محمد عبد الله',
    patientPhone = '01012345678',
    patientEmail = 'patient@myclinic.com',
    bloodType = 'O+',
    birthDate = '1982-05-14'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تعديل الملف الشخصي</h1>
                    <p class="text-[10px] text-clinic-muted">تحديث بياناتك الطبية والشخصية</p>
                </div>
            </div>

            <button type="button" data-nav-back class="text-xs font-bold text-clinic-primary hover:underline cursor-pointer">
                إلغاء
            </button>
        </header>

        <!-- 🔹 3. Scrollable Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- صورة الملف الشخصي -->
            <div class="flex flex-col items-center justify-center pt-2 space-y-2">
                <div class="relative">
                    <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-clinic-primary/30 p-0.5 bg-clinic-card shadow-sm">
                        <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80" alt="${patientName}" class="w-full h-full object-cover rounded-full" />
                    </div>
                    <button type="button" class="w-7 h-7 rounded-full bg-clinic-primary text-white flex items-center justify-center absolute bottom-0 right-0 border-2 border-clinic-card shadow-xs">
                        <span class="material-symbols-outlined text-[14px]">photo_camera</span>
                    </button>
                </div>
                <span class="text-[10px] text-clinic-muted">تغيير الصورة الشخصية</span>
            </div>

            <!-- الحقول الشخصية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-clinic-text border-b border-clinic-border/60 pb-2">البيانات الأساسية</h3>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-muted block">الاسم بالكامل</label>
                    <input type="text" value="${patientName}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary" />
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-muted block">رقم الهاتف المحمول</label>
                    <input type="tel" value="${patientPhone}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary" />
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-muted block">البريد الإلكتروني</label>
                    <input type="email" value="${patientEmail}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary" />
                </div>
            </div>

            <!-- الحقول الطبية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-clinic-text border-b border-clinic-border/60 pb-2">البيانات الصحية</h3>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-muted block">فصيلة الدم</label>
                        <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary">
                            <option value="O+" selected>O+ (إيجابي)</option>
                            <option value="A+">A+</option>
                            <option value="B+">B+</option>
                            <option value="AB+">AB+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-muted block">تاريخ الميلاد</label>
                        <input type="date" value="${birthDate}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary" />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-muted block">جهة اتصال الطوارئ (قريب)</label>
                    <input type="text" placeholder="الاسم ورقم الهاتف للطوارئ" value="أحمد عبد الله (أخ) - 01099887766" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary" />
                </div>
            </div>

        </div>

        <!-- 🔹 Sticky Save Action Bar -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="profile" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check</span>
                <span>حفظ التعديلات</span>
            </button>
        </div>

    </div>
    `;
};
