<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>المكالمة الصوتية الطبية - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg text-clinic-text">
        <!-- 🔹 Header -->
        <header class="p-4 flex items-center justify-between">
            <a href="{{ route('mobile.telehealth.chat') }}" class="w-9 h-9 rounded-2xl bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-text">
                <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
            <span class="text-[10px] font-bold text-clinic-muted bg-clinic-card px-3 py-1 rounded-full border border-clinic-border">
                {{ $data['quality'] }}
            </span>
        </header>

        <!-- جسم المكالمة الصوتية وتأثير النبض -->
        <div class="flex flex-col items-center justify-center space-y-5 text-center px-4">
            <div class="relative">
                <div class="w-32 h-32 rounded-full bg-clinic-primary/10 border-2 border-clinic-primary/30 flex items-center justify-center animate-ping absolute inset-0"></div>
                <img src="{{ $data['avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-32 h-32 rounded-full object-cover border-4 border-clinic-card shadow-2xl relative z-10" />
            </div>

            <div class="space-y-1">
                <h3 class="text-base font-black text-clinic-text">{{ $data['doctor_name'] }}</h3>
                <span class="text-xs font-mono font-bold text-clinic-primary block">{{ $data['call_duration'] }}</span>
                <span class="text-[10px] text-clinic-muted block">جاري المحادثة الصوتية مع الطبيب</span>
            </div>
        </div>

        <!-- أزرار التحكم -->
        <div class="p-6 pb-12 flex flex-col items-center space-y-4">
            <div class="flex items-center justify-center gap-5">
                <button type="button" class="w-12 h-12 rounded-full bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-text shadow-2xs hover:bg-clinic-primary/10 transition-all">
                    <span class="material-symbols-outlined text-[22px]">mic</span>
                </button>

                <button type="button" class="w-12 h-12 rounded-full bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-text shadow-2xs hover:bg-clinic-primary/10 transition-all">
                    <span class="material-symbols-outlined text-[22px]">volume_up</span>
                </button>

                <a href="{{ route('mobile.telehealth.chat') }}" class="w-16 h-16 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center shadow-lg shadow-rose-600/30 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[30px]">call_end</span>
                </a>
            </div>
        </div>
    </div>
</x-mobile.layout>
