<x-mobile.layout :activeTab="'home'">
    <x-slot:title>استوري وفيديوهات الطبيب - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/home" 
            title="فيديوهات واستوري الطبيب" 
            subtitle="نصائح طبية وإرشادات موثوقة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="space-y-3.5">
                @foreach ($data['stories'] as $story)
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border overflow-hidden shadow-xs space-y-3 transition-all hover:border-clinic-primary/40">
                        <!-- فيديو / صورة العرض -->
                        <div class="relative h-48 w-full bg-slate-900 group cursor-pointer overflow-hidden">
                            <img src="{{ $story['thumbnail'] }}" alt="{{ $story['title'] }}" class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-300" />
                            
                            <!-- زر التشغيل في المنتصف -->
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-14 h-14 rounded-full bg-clinic-primary/90 text-white flex items-center justify-center shadow-lg backdrop-blur-xs group-hover:scale-110 transition-transform">
                                    <span class="material-symbols-outlined text-[28px]">play_arrow</span>
                                </div>
                            </div>

                            <!-- الشارات العلوية والسفلية -->
                            <div class="absolute top-3 right-3 bg-slate-900/80 backdrop-blur-xs text-white text-[9px] font-black px-2.5 py-1 rounded-full border border-white/10">
                                {{ $story['category'] }}
                            </div>

                            <div class="absolute bottom-3 left-3 bg-slate-900/80 backdrop-blur-xs text-white text-[10px] font-mono font-black px-2.5 py-0.5 rounded-lg border border-white/10">
                                {{ $story['duration'] }}
                            </div>
                        </div>

                        <!-- عنوان وتفاصيل الفيديو -->
                        <div class="p-4 pt-1 space-y-3">
                            <h4 class="text-xs font-black text-clinic-text leading-relaxed">{{ $story['title'] }}</h4>
                            
                            <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium pt-2 border-t border-clinic-border/50">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                                        <span class="font-mono font-bold">{{ $story['views'] }}</span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px] text-rose-500">favorite</span>
                                        <span class="font-mono font-bold">{{ $story['likes'] }}</span>
                                    </span>
                                </div>

                                <button type="button" class="text-clinic-primary font-black flex items-center gap-1 hover:underline cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">share</span>
                                    <span>مشاركة</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-mobile.layout>
