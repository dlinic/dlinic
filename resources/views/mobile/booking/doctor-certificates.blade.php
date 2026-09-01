<x-mobile.layout :activeTab="'home'">
    <x-slot:title>الشهادات والاعتمادات الطبية - د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/doctor-profile" 
            title="الاعتمادات والخبرات" 
            subtitle="السيرة الذاتية والدرجات العلمية" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- ملخص إحصائيات الطبيب -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs flex items-center gap-3.5">
                <img src="{{ $data['avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-14 h-14 rounded-2xl object-cover border border-clinic-primary/20 shrink-0 shadow-2xs" />
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h3 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h3>
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">verified</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $data['doctor_title'] }}</p>
                </div>
            </div>

            <!-- إحصائيات الخبرة الإكلينيكية -->
            <div class="grid grid-cols-3 gap-2 text-center">
                @foreach ($data['stats'] as $stat)
                    <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs space-y-0.5">
                        <span class="text-base font-black text-clinic-primary font-mono block">{{ $stat['value'] }}</span>
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <!-- الزمالات والشهادات الدولية -->
            <div class="space-y-2.5">
                <h4 class="text-xs font-black text-clinic-text px-1">الشهادات والزمالات الدولية</h4>

                <div class="space-y-2.5">
                    @foreach ($data['degrees'] as $degree)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-start gap-3 transition-all hover:border-clinic-primary/30">
                            <div class="w-10 h-10 rounded-xl {{ $degree['color'] }} flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">{{ $degree['icon'] }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h5 class="text-xs font-black text-clinic-text truncate">{{ $degree['title'] }}</h5>
                                    <span class="text-[9px] text-clinic-muted font-mono font-bold">{{ $degree['year'] }}</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $degree['institution'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- الجوائز والتكريمات -->
            <div class="space-y-2.5">
                <h4 class="text-xs font-black text-clinic-text px-1">الجوائز والتكريمات الطبية</h4>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs">
                    @foreach ($data['awards'] as $award)
                        <div class="p-3 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="material-symbols-outlined text-[16px] text-amber-500 shrink-0">military_tech</span>
                                <div class="truncate">
                                    <h6 class="text-[11px] font-black text-clinic-text truncate">{{ $award['title'] }}</h6>
                                    <span class="text-[9px] text-clinic-muted font-medium">{{ $award['giver'] }}</span>
                                </div>
                            </div>
                            <span class="text-[10px] text-clinic-muted font-mono font-bold shrink-0">{{ $award['year'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
