<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>متابعة طابور العيادة اللحظي - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/appointments" 
            title="شاشة الطابور اللحظي" 
            subtitle="متابعة دورك الحي في استراحة العيادة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- بطاقة رقم الطابور الحالية والمريض -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border p-5 shadow-xs text-center space-y-4 relative overflow-hidden">
                
                <div class="inline-flex items-center gap-1.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 px-3 py-1 rounded-full text-xs font-black border border-emerald-500/20">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>طابور الكشف نشط ومباشر</span>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <!-- الدور الحالي عند الطبيب -->
                    <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/50 space-y-1">
                        <span class="text-[10px] text-clinic-muted font-bold block">الدور الحالي بالكشف:</span>
                        <span class="text-3xl font-black text-clinic-text font-mono block">#{{ $data['current_turn'] }}</span>
                        <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-black block">داخل الغرفة الآن</span>
                    </div>

                    <!-- دور المريض -->
                    <div class="bg-clinic-primary-soft p-3.5 rounded-2xl border border-clinic-primary/30 space-y-1">
                        <span class="text-[10px] text-clinic-primary font-bold block">رقم دورك أنت:</span>
                        <span class="text-3xl font-black text-clinic-primary font-mono block">#{{ $data['my_turn'] }}</span>
                        <span class="text-[9px] text-clinic-primary font-black block">متبقي مريضان فقط</span>
                    </div>
                </div>

                <!-- شريط الوقت المتوقع للانتظار -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2 text-clinic-muted font-bold">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">avg_time</span>
                        <span>الوقت التقديري المتوقع لدخولك:</span>
                    </div>
                    <span class="font-mono font-black text-clinic-primary">{{ $data['estimated_wait_time'] }}</span>
                </div>
            </div>

            <!-- تفاصيل الطبيب وغرفة الكشف -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs space-y-2 text-xs">
                <div class="flex items-center justify-between text-clinic-muted">
                    <span>مكان الكشف:</span>
                    <span class="font-bold text-clinic-text">{{ $data['clinic_room'] }}</span>
                </div>
                <div class="flex items-center justify-between text-clinic-muted pt-1.5 border-t border-clinic-border/40">
                    <span>حالة الطبيب:</span>
                    <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $data['doctor_status'] }}</span>
                </div>
            </div>

            <!-- سجل الحالات الأخيرة في الطابور -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">سجل الطابور المباشر اليوم</h5>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs">
                    @foreach ($data['recent_history'] as $item)
                        <div class="p-3 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-clinic-bg-subtle font-mono font-black text-clinic-primary flex items-center justify-center text-[11px]">#{{ $item['turn'] }}</span>
                                <span class="font-bold text-clinic-text text-[11px]">{{ $item['status'] }}</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted font-mono">{{ $item['time'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
