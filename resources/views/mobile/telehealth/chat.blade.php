<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>المحادثة الطبية الفورية - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <a href="/mobile/home" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
                
                <div class="relative">
                    <img src="{{ $data['avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-10 h-10 rounded-full object-cover border border-clinic-primary/20 shadow-2xs" />
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-clinic-card"></span>
                </div>

                <div class="text-right">
                    <h2 class="text-xs font-black text-clinic-text leading-tight">{{ $data['doctor_name'] }}</h2>
                    <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold">{{ $data['status_text'] }}</span>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('mobile.telehealth.audio-call') }}" class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">call</span>
                </a>
                <a href="{{ route('mobile.telehealth.video-call') }}" class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">videocam</span>
                </a>
            </div>
        </header>

        <!-- 🔹 شريط السياق الطبي المثبت -->
        <div class="bg-clinic-primary-soft/90 border-b border-clinic-primary/20 px-3.5 py-1.5 flex items-center justify-between text-[10px] text-clinic-text flex-shrink-0 z-30">
            <div class="flex items-center gap-1.5 truncate">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">event_note</span>
                <span class="font-bold truncate">{{ $data['context_notice'] }}</span>
            </div>
            <a href="{{ route('mobile.booking.appointment-details') }}" class="text-clinic-primary font-black hover:underline shrink-0 text-[9px]">التفاصيل</a>
        </div>

        <!-- 🔹 منطقة الرسائل والفقاعات -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <div class="text-center my-2">
                <span class="text-[9px] font-bold text-clinic-muted bg-clinic-bg-subtle px-3 py-1 rounded-full border border-clinic-border">
                    اليوم • محادثة مشفرة طبياً
                </span>
            </div>

            @foreach ($data['messages'] as $msg)
                @if ($msg['sender'] === 'clinic')
                    <div class="flex items-end gap-2 max-w-[85%]">
                        <div class="bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-1">
                            <p class="text-xs font-medium leading-relaxed">{{ $msg['text'] }}</p>
                            <span class="text-[9px] text-clinic-muted font-mono block text-left">{{ $msg['time'] }}</span>
                        </div>
                    </div>
                @else
                    <div class="flex items-end justify-start gap-2 max-w-[85%] mr-auto">
                        <div class="bg-clinic-primary text-white p-3 rounded-2xl rounded-bl-xs shadow-xs space-y-1">
                            @if (isset($msg['type']) && $msg['type'] === 'attachment')
                                <div class="bg-white/10 p-2 rounded-xl flex items-center gap-2 border border-white/20">
                                    <span class="material-symbols-outlined text-[20px]">description</span>
                                    <div class="text-right">
                                        <span class="text-[11px] font-bold block">{{ $msg['filename'] }}</span>
                                        <span class="text-[9px] opacity-80 block">{{ $msg['filesize'] }}</span>
                                    </div>
                                </div>
                            @else
                                <p class="text-xs font-medium leading-relaxed">{{ $msg['text'] }}</p>
                            @endif
                            <div class="flex items-center justify-between text-[9px] text-white/80 font-mono pt-0.5">
                                <span>{{ $msg['time'] }}</span>
                                <span class="material-symbols-outlined text-[12px]">done_all</span>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach

        </div>

        <!-- 🔹 شريط إدخال الرسالة والمرفقات -->
        <div class="p-3 bg-clinic-card border-t border-clinic-border flex items-center gap-2 flex-shrink-0 z-40">
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">attach_file</span>
            </button>
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">mic</span>
            </button>
            <input type="text" placeholder="اكتب استفسارك الطبي هنا..." class="flex-1 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-primary text-white flex items-center justify-center shadow-xs hover:bg-clinic-primary-hover transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">send</span>
            </button>
        </div>
    </div>
</x-mobile.layout>
