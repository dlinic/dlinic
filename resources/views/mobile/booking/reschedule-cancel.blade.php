<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تعديل أو إلغاء الموعد - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/appointments" 
            title="تعديل أو إلغاء الموعد" 
            subtitle="إدارة وتغيير تفاصيل الحجز" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كارت الموعد الحالي -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ $data['appointment']['doctor_name'] }}</h4>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ $data['appointment']['service'] }}</span>
                    </div>
                    <span class="text-[9px] font-mono font-bold text-clinic-primary bg-clinic-bg-subtle px-2.5 py-1 rounded-lg border border-clinic-border">
                        {{ $data['appointment']['id'] }}
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between text-xs">
                    <span class="font-bold text-clinic-text">{{ $data['appointment']['date'] }}</span>
                    <span class="font-mono font-black text-clinic-primary">{{ $data['appointment']['time'] }}</span>
                </div>
            </div>

            <!-- سياسة التعديل والإلغاء -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center gap-2.5 text-xs text-clinic-muted">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0">verified_user</span>
                <span class="text-[11px] font-medium leading-relaxed">{{ $data['policy'] }}</span>
            </div>

            <!-- خيارات الإجراء -->
            <div class="space-y-2.5 pt-2">
                <!-- خيار إعادة الجدولة -->
                <a href="{{ route('mobile.booking') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    <span>اختيار موعد وتاريخ جديد (إعادة جدولة)</span>
                </a>

                <!-- خيار إلغاء الموعد -->
                <button type="button" class="w-full bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-xs font-black py-3 rounded-2xl transition-all cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                    <span>تأكيد إلغاء الموعد نهائياً</span>
                </button>
            </div>

        </div>
    </div>
</x-mobile.layout>
