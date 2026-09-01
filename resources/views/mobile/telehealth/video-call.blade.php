<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>مكالمة الفيديو مع الطبيب - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white">
        
        <!-- خلفية فيديو الطبيب الكبيرة -->
        <div class="absolute inset-0 z-0">
            <img src="{{ $data['doctor_avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-full h-full object-cover opacity-90" />
            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/80 via-transparent to-slate-950/90"></div>
        </div>

        <!-- الشريط العلوي للمكالمة -->
        <div class="relative z-10 p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('mobile.telehealth.chat') }}" class="w-9 h-9 rounded-2xl bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </a>
                <div class="text-right">
                    <h3 class="text-xs font-black text-white">{{ $data['doctor_name'] }}</h3>
                    <span class="text-[10px] text-emerald-400 font-mono font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>08:24 • جودة HD</span>
                    </span>
                </div>
            </div>

            <!-- صورة المريض العائمة (Picture-in-Picture) -->
            <div class="w-20 h-28 rounded-2xl overflow-hidden border-2 border-white/20 shadow-2xl relative">
                <img src="{{ $data['patient_avatar'] }}" alt="Patient" class="w-full h-full object-cover" />
                <span class="absolute bottom-1 right-1 text-[8px] bg-black/60 px-1.5 py-0.5 rounded font-bold">أنت</span>
            </div>
        </div>

        <!-- أزرار التحكم بالمكالمة السفلية -->
        <div class="relative z-10 p-6 pb-10 flex flex-col items-center space-y-4">
            
            <div class="flex items-center justify-center gap-4">
                <button type="button" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 transition-all">
                    <span class="material-symbols-outlined text-[22px]">mic</span>
                </button>

                <button type="button" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 transition-all">
                    <span class="material-symbols-outlined text-[22px]">videocam</span>
                </button>

                <a href="{{ route('mobile.telehealth.chat') }}" class="w-16 h-16 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center shadow-lg shadow-rose-600/40 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[30px]">call_end</span>
                </a>

                <button type="button" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 transition-all">
                    <span class="material-symbols-outlined text-[22px]">switch_camera</span>
                </button>

                <button type="button" class="w-12 h-12 rounded-full bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white hover:bg-white/25 transition-all">
                    <span class="material-symbols-outlined text-[22px]">chat</span>
                </button>
            </div>

            <span class="text-[10px] text-white/70 font-medium">مكالمة استشارة طبية مشفرة من طرف لطرف</span>
        </div>

    </div>
</x-mobile.layout>
