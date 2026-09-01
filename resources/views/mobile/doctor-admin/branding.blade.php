<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تخصيص هوية العيادة - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="تخصيص الهوية والبراند" subtitle="ألوان العيادة والشعار الرسمي" :showMenu="true" :showThemeToggle="true" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم العيادة الرسمي</label>
                    <input type="text" value="{{ $data['clinic_name'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">الشعار والوصف الترويجي (Slogan)</label>
                    <input type="text" value="{{ $data['tagline'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">اللون الأساسي للعيادة (Brand Color)</label>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-teal-600 border-2 border-clinic-border shrink-0 shadow-xs"></div>
                        <input type="text" value="{{ $data['primary_color'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text text-left" dir="ltr" />
                    </div>
                </div>
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                حفظ التغييرات
            </button>
        </div>
    </div>
</x-mobile.layout>
