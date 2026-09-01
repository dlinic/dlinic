<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>فحص تجهيزات الاتصال - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/telehealth/chat" 
            title="فحص تجهيزات الاتصال" 
            subtitle="التحقق من الكاميرا والمايك قبل المكالمة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- نافذة معاينة الكاميرا المبدئية -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="relative h-44 rounded-2xl bg-slate-900 overflow-hidden flex items-center justify-center border border-clinic-border">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=300&auto=format&fit=crop&q=80" alt="Preview" class="w-full h-full object-cover opacity-85" />
                    <span class="absolute top-2.5 right-2.5 bg-black/60 backdrop-blur-xs text-white text-[9px] font-black px-2.5 py-1 rounded-full">
                        معاينة الكاميرا الأمامية
                    </span>
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <span class="text-clinic-muted font-bold">موعد استشارتك:</span>
                    <span class="text-clinic-primary font-black">{{ $data['appointment_time'] }}</span>
                </div>
            </div>

            <!-- قائمة الفحص الذاتي للتجهيزات -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">حالة التجهيزات الفنية</h5>

                <div class="space-y-2">
                    @foreach ($data['checklist'] as $item)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">{{ $item['icon'] }}</span>
                                </div>
                                <div>
                                    <h6 class="text-xs font-black text-clinic-text">{{ $item['name'] }}</h6>
                                    <span class="text-[10px] text-clinic-muted font-medium">{{ $item['status'] }}</span>
                                </div>
                            </div>

                            <span class="material-symbols-outlined text-[20px] text-emerald-500">check_circle</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- زر دخول غرفة الاستشارة -->
            <a href="{{ route('mobile.telehealth.video-call') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">video_call</span>
                <span>دخول غرفة الاستشارة الطبية المباشرة</span>
            </a>

        </div>
    </div>
</x-mobile.layout>
