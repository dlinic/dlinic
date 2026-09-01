<x-mobile.layout :activeTab="'booking'">
    <x-slot:title>قائمة الانتظار الذكية - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/booking" 
            title="قائمة الانتظار الذكية" 
            subtitle="احجز دورك في حال إلغاء أي موعد شاغر" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كارت حالة الانتظار -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs text-center space-y-3">
                <div class="w-14 h-14 rounded-3xl bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 flex items-center justify-center mx-auto shadow-xs">
                    <span class="material-symbols-outlined text-[30px]">notifications_active</span>
                </div>

                <div class="space-y-1">
                    <h4 class="text-xs font-black text-clinic-text">أنت مسجل في قائمة الانتظار الذكية</h4>
                    <p class="text-[10px] text-clinic-muted font-medium">الموعد المطلوب: <span class="font-bold text-clinic-text">{{ $data['requested_date'] }}</span></p>
                </div>

                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between text-xs">
                    <span class="text-clinic-muted font-bold">ترتيبك في قائمة الانتظار:</span>
                    <span class="font-mono font-black text-clinic-primary text-sm">#{{ $data['waitlist_position'] }}</span>
                </div>
            </div>

            <!-- تنبيه سياسة الإشعار الفوري -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2 text-xs">
                <div class="flex items-center gap-2 text-clinic-primary font-black">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                    <span>كيف تعمل قائمة الانتظار؟</span>
                </div>
                <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
                    {{ $data['alert_policy'] }}
                </p>
            </div>

            <!-- زر إلغاء التسجيل في قائمة الانتظار -->
            <button type="button" class="w-full bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-xs font-black py-3 rounded-2xl transition-all cursor-pointer">
                إلغاء التسجيل في قائمة الانتظار
            </button>

        </div>
    </div>
</x-mobile.layout>
