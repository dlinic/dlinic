<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تتبع شحن الطلب - متجر {{ $clinicName }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            title="تتبع شحن وتوصيل الطلب" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كارت رقم الشحنة والحالة -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                    <span class="text-[10px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-full">
                        {{ $data['order_id'] }}
                    </span>
                    <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>{{ $data['status'] }}</span>
                    </span>
                </div>

                <div class="space-y-1">
                    <span class="text-[10px] text-clinic-muted font-bold block">الوقت التقديري للوصول:</span>
                    <h3 class="text-xs font-black text-clinic-text">{{ $data['estimated_delivery'] }}</h3>
                </div>

                <!-- بيانات مندوب التوصيل -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-clinic-primary text-white flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">two_wheeler</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block">{{ $data['courier_name'] }}</span>
                            <span class="text-[9px] text-clinic-muted font-mono font-bold">{{ $data['courier_phone'] }}</span>
                        </div>
                    </div>

                    <a href="tel:{{ $data['courier_phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all">
                        <span class="material-symbols-outlined text-[16px]">call</span>
                    </a>
                </div>
            </div>

            <!-- خط زمني لتتبع مراحل الطلب (Tracking Timeline) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-2xs space-y-4">
                <h5 class="text-xs font-black text-clinic-text">مراحل تجهيز وتوصيل الطلب</h5>

                <div class="space-y-4 relative pr-2 border-r-2 border-clinic-border/60 mr-2">
                    @foreach ($data['steps'] as $step)
                        <div class="relative pr-4 space-y-0.5">
                            <span class="absolute -right-[13px] top-0.5 w-4 h-4 rounded-full {{ $step['done'] ? 'bg-emerald-500 text-white' : 'bg-slate-300 dark:bg-slate-700 text-slate-500' }} flex items-center justify-center text-[9px] font-bold">
                                ✓
                            </span>
                            <h6 class="text-xs font-black {{ $step['done'] ? 'text-clinic-text' : 'text-clinic-muted' }}">{{ $step['title'] }}</h6>
                            <span class="text-[9px] text-clinic-muted font-mono block">{{ $step['time'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('mobile.store.orders-history', array_filter(['clinic_id' => $clinic?->id])) }}" class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                <span>عرض سجل كافة طلباتي السابقة</span>
            </a>

        </div>
    </div>
</x-mobile.layout>
