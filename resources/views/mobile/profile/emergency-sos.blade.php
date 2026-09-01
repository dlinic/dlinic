<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>طوارئ القلب والدعم العاجل - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/profile" 
            title="طوارئ القلب والدعم العاجل" 
            subtitle="بروتوكول التعامل مع الحالات الطارئة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- تنبيه الطوارئ البارز والأزرار الفورية -->
            <div class="bg-rose-500/10 border border-rose-500/30 rounded-3xl p-5 shadow-xs text-center space-y-3">
                <div class="w-16 h-16 rounded-full bg-rose-500 text-white flex items-center justify-center mx-auto shadow-lg shadow-rose-500/30 animate-pulse">
                    <span class="material-symbols-outlined text-[32px]">e911_emergency</span>
                </div>

                <div class="space-y-1">
                    <h3 class="text-sm font-black text-rose-600 dark:text-rose-400">إذا كنت تعاني من ألم شديد بالصدر</h3>
                    <p class="text-[11px] text-clinic-muted font-bold">يرجى الاتصال بالإسعاف أو خط الطوارئ فوراً وعدم التأخر</p>
                </div>

                <!-- أزرار الاتصال السريع -->
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <a href="tel:{{ $data['emergency_hotline'] }}" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">call</span>
                        <span>الإسعاف ({{ $data['emergency_hotline'] }})</span>
                    </a>

                    <a href="tel:{{ $data['clinic_emergency_phone'] }}" class="bg-clinic-card text-clinic-text border border-clinic-border text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">local_hospital</span>
                        <span>طوارئ العيادة</span>
                    </a>
                </div>
            </div>

            <!-- الإرشادات والتعليمات الفورية لحين وصول الإسعاف -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-center gap-2 text-clinic-text font-black text-xs">
                    <span class="material-symbols-outlined text-[18px] text-amber-500">warning</span>
                    <span>تعليمات عاجلة لحين وصول الرعاية الطبية:</span>
                </div>

                <ul class="space-y-2 text-[10px] text-clinic-muted font-medium">
                    @foreach ($data['immediate_guidelines'] as $guideline)
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[14px] text-rose-500 shrink-0">check_circle</span>
                            <span>{{ $guideline }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- أقرب مستشفيات ومراكز طوارئ قلب مجهزة -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">أقرب مراكز طوارئ مجهزة للقسطرة</h5>

                <div class="space-y-2">
                    @foreach ($data['nearest_hospitals'] as $hospital)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between">
                            <div class="space-y-0.5">
                                <h6 class="text-xs font-black text-clinic-text">{{ $hospital['name'] }}</h6>
                                <span class="text-[10px] text-clinic-muted font-medium">يبعد عن موقعك: <strong class="text-clinic-primary font-mono font-bold">{{ $hospital['distance'] }}</strong></span>
                            </div>

                            <a href="tel:{{ $hospital['phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">call</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
