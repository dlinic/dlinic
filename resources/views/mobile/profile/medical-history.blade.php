<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>السجل المرضي والتاريخ العلاجي - عيادة د. أحمد</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="السجل المرضي والتاريخ العلاجي" 
            subtitle="التاريخ الصحي وملف المريض الموحد" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-20 text-right">
            <!-- 1. ملخص ملف المريض -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ $data['patient']['name'] }}</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5 font-medium">
                        ملف طبي: <span class="font-mono text-clinic-primary font-bold">{{ $data['patient']['file_number'] }}</span> • تم التحديث: {{ $data['patient']['last_updated'] }}
                    </p>
                </div>
                <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[13px]">verified</span>
                    {{ $data['patient']['status'] }}
                </span>
            </div>

            <!-- 2. الحساسية الدوائية والغذائية (تحذير عالي) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-red-500/30 shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-black text-red-600 dark:text-red-400 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">emergency</span>
                        الحساسية الدوائية والغذائية (تنبيه حرج)
                    </h4>
                    <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-red-500/10 text-red-600 border border-red-500/20">
                        {{ count($data['allergies']) }} مسجلة
                    </span>
                </div>

                <div class="space-y-2">
                    @foreach ($data['allergies'] as $allergy)
                        <div class="p-2.5 rounded-xl bg-red-500/5 border border-red-500/15 flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-red-500 mt-1.5 shrink-0"></span>
                            <div class="flex-1">
                                <span class="text-xs font-black text-clinic-text block">{{ $allergy['name'] }}</span>
                                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ $allergy['notes'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 3. الأمراض المزمنة المسجلة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">cardiology</span>
                    الأمراض المزمنة المسجلة
                </h4>

                <div class="space-y-2 text-xs">
                    @foreach ($data['chronic_diseases'] as $disease)
                        <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/60 flex items-center justify-between">
                            <div class="space-y-0.5">
                                <span class="font-black text-clinic-text block">{{ $disease['name'] }}</span>
                                <span class="text-[10px] text-clinic-muted block">منذ عام {{ $disease['since'] }} • {{ $disease['treatment'] }}</span>
                            </div>
                            <span class="inline-flex items-center text-[10px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 shrink-0">
                                {{ $disease['status'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 4. العمليات الجراحية السابقة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-purple-600">health_and_safety</span>
                    العمليات الجراحية والإجراءات السابقة
                </h4>

                <div class="space-y-2">
                    @foreach ($data['surgeries'] as $surgery)
                        <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/60 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-black text-clinic-text block">{{ $surgery['title'] }}</span>
                                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ $surgery['hospital'] }} • {{ $surgery['doctor'] }}</span>
                            </div>
                            <span class="text-[10px] font-bold font-mono text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border shrink-0">
                                {{ $surgery['year'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 5. التاريخ الوراثي والعائلي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-amber-500">family_history</span>
                    التاريخ المرضي العائلي
                </h4>

                <ul class="space-y-1.5 text-xs text-clinic-muted pr-2 font-medium">
                    @foreach ($data['family_history'] as $item)
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- زر التحديث -->
            <div class="pt-2 pb-6">
                <a href="{{ route('mobile.profile.edit') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs py-3.5 rounded-2xl shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">edit_note</span>
                    <span>تحديث السجل الطبي والحساسية</span>
                </a>
            </div>
        </div>
    </div>
</x-mobile.layout>
