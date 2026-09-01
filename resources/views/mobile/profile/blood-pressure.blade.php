<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>متابعة قياس ضغط الدم والنبض - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/profile" 
            title="متابعة ضغط الدم" 
            subtitle="سجل القياسات الحيوية والنبض" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- بطاقة القياس الأخير -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                    <span class="inline-flex items-center gap-1 text-[9px] font-black px-2.5 py-1 rounded-full {{ $data['latest']['badge_class'] }} border">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>{{ $data['latest']['status'] }}</span>
                    </span>
                    <span class="text-[10px] font-bold text-clinic-muted">آخر قياس: {{ $data['latest']['time'] }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/40 space-y-1">
                        <span class="text-[10px] text-clinic-muted font-bold block">ضغط الدم (انقباضي / انبساطي)</span>
                        <span class="text-2xl font-black text-clinic-primary font-mono block">{{ $data['latest']['systolic'] }}/{{ $data['latest']['diastolic'] }}</span>
                        <span class="text-[9px] text-clinic-muted font-mono block">mmHg</span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/40 space-y-1">
                        <span class="text-[10px] text-clinic-muted font-bold block">معدل نبضات القلب</span>
                        <span class="text-2xl font-black text-rose-500 font-mono block">{{ $data['latest']['heart_rate'] }}</span>
                        <span class="text-[9px] text-clinic-muted font-mono block">نبضة / دقيقة</span>
                    </div>
                </div>
            </div>

            <!-- رسم توضيحي لأسبوع القياسات -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <h5 class="font-black text-clinic-text">معدل الضغط خلال الأسبوع</h5>
                    <span class="text-[10px] text-clinic-primary font-bold">متوسط: 121/80</span>
                </div>

                <!-- تمثيل بياني عمودي مبسط بنظيف وبدون Inline CSS -->
                <div class="grid grid-cols-6 gap-2 pt-4 pb-2 items-end h-28 border-b border-clinic-border/50 text-center">
                    @foreach ($data['chart_points'] as $index => $point)
                        @php
                            $heights = ['h-16', 'h-14', 'h-12', 'h-20', 'h-16', 'h-14'];
                            $hClass = $heights[$index % count($heights)];
                        @endphp
                        <div class="flex flex-col items-center gap-1.5 h-full justify-end">
                            <div class="w-full bg-clinic-primary/20 rounded-t-lg hover:bg-clinic-primary/40 transition-all flex flex-col justify-end p-0.5 {{ $hClass }}">
                                <div class="w-full bg-clinic-primary rounded-t-md h-2"></div>
                            </div>
                            <span class="text-[8px] text-clinic-muted font-bold">{{ $point['day'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- سجل القياسات السابقة -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">سجل القياسات المسجلة</h5>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs">
                    @foreach ($data['history'] as $item)
                        <div class="p-3 flex items-center justify-between text-xs">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-black text-clinic-primary">{{ $item['bp'] }}</span>
                                    <span class="text-[9px] text-clinic-muted font-mono">({{ $item['hr'] }})</span>
                                </div>
                                <span class="text-[9px] text-clinic-muted font-medium block">{{ $item['note'] }}</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted font-bold">{{ $item['date'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
