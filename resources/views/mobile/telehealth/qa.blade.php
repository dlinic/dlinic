<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>بنك الأسئلة واستشر الطبيب - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/home" 
            title="بنك الأسئلة الطبية" 
            subtitle="إجابات موثوقة من الطبيب الاستشاري" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- شريط فئات الأسئلة -->
            <div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1">
                @foreach ($data['categories'] as $index => $cat)
                    <button type="button" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition-all {{ $index === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>

            <!-- قائمة الأسئلة والأجوبة (FAQ Accordion Style) -->
            <div class="space-y-3">
                @foreach ($data['faqs'] as $faq)
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-2.5 transition-all hover:border-clinic-primary/40">
                        <div class="flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 mt-0.5">
                                <span class="material-symbols-outlined text-[16px]">quiz</span>
                            </div>
                            <h4 class="text-xs font-black text-clinic-text leading-snug">{{ $faq['q'] }}</h4>
                        </div>

                        <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 text-[11px] text-clinic-muted font-medium leading-relaxed">
                            <p>{{ $faq['a'] }}</p>
                        </div>

                        <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1">
                            <span class="flex items-center gap-1 font-mono">
                                <span class="material-symbols-outlined text-[13px]">visibility</span>
                                <span>{{ $faq['views'] }} مشاهدة</span>
                            </span>
                            <span class="text-clinic-primary font-bold">إجابة معتمدة ✓</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- زر اسأل الطبيب سؤالك الخاص -->
            <div class="pt-2">
                <a href="{{ route('mobile.telehealth.chat') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">contact_support</span>
                    <span>لم تجد إجابة؟ استشر الطبيب مباشرة</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>
