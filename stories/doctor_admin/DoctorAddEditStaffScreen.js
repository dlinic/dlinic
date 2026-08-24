/**
 * ➕ DoctorAddEditStaffScreen Component for Storybook
 * شاشة إضافة وتعديل موظف وتحديد الصلاحيات والفروع (Staff Form & Role Matrix)
 */
export const createDoctorAddEditStaffScreen = ({
    isEdit = false,
    staffName = 'نورهان علي حسن',
    phone = '01098765432',
    email = 'nourhan@myclinic.com',
    staffType = 'secretary'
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_staff_list" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">${isEdit ? 'تعديل بيانات الموظف' : 'إضافة موظف جديد'}</h1>
                    <p class="text-[10px] text-clinic-muted">تحديد الدور والصلاحيات والفروع</p>
                </div>
            </div>

            <button type="button" data-nav="admin_staff_list" class="text-xs font-bold text-clinic-primary hover:underline cursor-pointer">
                إلغاء
            </button>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- 1. البيانات الأساسية للموظف -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">person</span>
                    <span>البيانات الشخصية</span>
                </span>

                <div class="space-y-2.5">
                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">الاسم بالكامل *</label>
                        <input type="text" value="${isEdit ? staffName : ''}" placeholder="مثال: نورهان علي حسن" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">رقم الهاتف (لتسجيل الدخول) *</label>
                        <input type="tel" value="${isEdit ? phone : ''}" placeholder="01012345678" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary font-mono text-left" dir="ltr">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">البريد الإلكتروني (اختياري)</label>
                        <input type="email" value="${isEdit ? email : ''}" placeholder="staff@myclinic.com" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-left" dir="ltr">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">كلمة المرور المؤقتة *</label>
                        <input type="password" placeholder="••••••••" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-left" dir="ltr">
                    </div>
                </div>
            </div>

            <!-- 2. تحديد المسمى الوظيفي والدور -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">work</span>
                    <span>المسمى الوظيفي والدور</span>
                </span>

                <div class="grid grid-cols-2 gap-2">
                    <label class="p-3 rounded-xl border-2 border-clinic-primary bg-clinic-primary-soft/30 flex items-center justify-between cursor-pointer">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">سكرتارية</span>
                            <span class="text-[9px] text-clinic-muted block">استقبال وحجوزات</span>
                        </div>
                        <input type="radio" name="role_type" value="secretary" checked class="w-4 h-4 text-clinic-primary shrink-0">
                    </label>

                    <label class="p-3 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center justify-between cursor-pointer">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">تمريض</span>
                            <span class="text-[9px] text-clinic-muted block">قياسات سريرية</span>
                        </div>
                        <input type="radio" name="role_type" value="nurse" class="w-4 h-4 text-clinic-primary shrink-0">
                    </label>

                    <label class="p-3 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center justify-between cursor-pointer">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">محاسب</span>
                            <span class="text-[9px] text-clinic-muted block">خزينة ومدفوعات</span>
                        </div>
                        <input type="radio" name="role_type" value="accountant" class="w-4 h-4 text-clinic-primary shrink-0">
                    </label>

                    <label class="p-3 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center justify-between cursor-pointer">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">طبيب مساعد</span>
                            <span class="text-[9px] text-clinic-muted block">فحص أولي</span>
                        </div>
                        <input type="radio" name="role_type" value="assistant_doctor" class="w-4 h-4 text-clinic-primary shrink-0">
                    </label>
                </div>
            </div>

            <!-- 3. الفروع المصرح بها -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">domain</span>
                    <span>الفروع المصرح للموظف بالعمل بها</span>
                </span>

                <div class="space-y-2">
                    <label class="flex items-center justify-between p-2 rounded-xl bg-clinic-bg border border-clinic-border cursor-pointer">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded">
                            <span class="text-xs font-bold text-clinic-text">الفرع الرئيسي - المعادي</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted">السبت إلى الأربعاء</span>
                    </label>

                    <label class="flex items-center justify-between p-2 rounded-xl bg-clinic-bg border border-clinic-border cursor-pointer">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded">
                            <span class="text-xs font-bold text-clinic-text">فرع التجمع الخامس</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted">الأحد والثلاثاء</span>
                    </label>

                    <label class="flex items-center justify-between p-2 rounded-xl bg-clinic-bg border border-clinic-border cursor-pointer">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" class="w-4 h-4 text-clinic-primary rounded">
                            <span class="text-xs font-bold text-clinic-text">فرع المهندسين</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted">قريباً</span>
                    </label>
                </div>
            </div>

            <!-- 4. مصفوفة الصلاحيات المخصصة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">shield_person</span>
                        <span>الصلاحيات الممنوحة</span>
                    </span>
                    <span class="text-[9px] text-clinic-muted">مخصصة</span>
                </div>

                <div class="space-y-2 divide-y divide-clinic-border/40">
                    
                    <label class="flex items-start gap-2.5 pt-2 cursor-pointer">
                        <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded mt-0.5">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block">تسجيل حضور المرضى ومسح الباركود</span>
                            <span class="text-[10px] text-clinic-muted block">مسح QR كود تذكرة الكشف من الاستقبال</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 pt-2 cursor-pointer">
                        <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded mt-0.5">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block">إضافة موعد وتعديل الحجوزات</span>
                            <span class="text-[10px] text-clinic-muted block">حجز كشوفات يدوية أو إلغاء مواعيد</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 pt-2 cursor-pointer">
                        <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded mt-0.5">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block">تسجيل القياسات الحيوية والضغط</span>
                            <span class="text-[10px] text-clinic-muted block">إدخال الضغط، السكر، الوزن لملف المريض</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 pt-2 cursor-pointer">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary rounded mt-0.5">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block">تحصيل الرسوم والخزينة اليومية</span>
                            <span class="text-[10px] text-clinic-muted block">تسجيل استلام النقدية وتقفيل الوردية</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 pt-2 cursor-pointer">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary rounded mt-0.5">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-clinic-text block">الاطلاع على السجل الطبي والتحاليل</span>
                            <span class="text-[10px] text-clinic-muted block">فتح تفاصيل التاريخ العلاجي والروشتات</span>
                        </div>
                    </label>

                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Action Bottom Bar -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_staff_list" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>${isEdit ? 'حفظ التعديلات وتحديث الصلاحيات' : 'إضافة الموظف وإرسال كود الدعوة'}</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
