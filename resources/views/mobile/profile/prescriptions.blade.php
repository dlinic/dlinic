<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>الروشتات وصرف الأدوية - عيادة د. أحمد</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="الروشتات وصرف الأدوية" 
            subtitle="أرشيف الروشتات الطبية والجرعات النشطة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right">
            
            <!-- 1. شريط إحصائي علوي مع أزرار الإضافة السريعة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                            <span class="material-symbols-outlined text-[20px]">prescriptions</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">الروشتات الطبية المسجلة</h3>
                            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">
                                لديك <span class="font-bold text-emerald-600">{{ $data['active_count'] }} روشتات نشطة</span> من أصل {{ $data['total_count'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- أزرار إضافة الروشتة -->
                <div class="grid grid-cols-2 gap-2 pt-1 border-t border-clinic-border/60">
                    <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 px-3 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">photo_camera</span>
                        <span>تصوير ورفع روشتة</span>
                    </button>

                    <a href="{{ route('mobile.profile.refill-request') }}" class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 px-3 rounded-xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">autorenew</span>
                        <span>طلب تجديد روشتة</span>
                    </a>
                </div>
            </div>

            <!-- 2. فلاتر التبويب السريع -->
            <x-mobile.category-pills :categories="$data['categories'] ?? []" :activeIndex="0" />

            <!-- 3. قائمة بطاقات الروشتات -->
            <div class="space-y-3.5">
                @foreach ($data['prescriptions'] as $prescription)
                    <x-mobile.profile.prescription-card :prescription="$prescription" />
                @endforeach
            </div>
        </div>
    </div>
</x-mobile.layout>
