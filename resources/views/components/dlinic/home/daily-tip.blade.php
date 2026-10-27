@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'title' => 'أهمية قياس الضغط في أوقات الراحة',
    'description' => 'يفضل قراءة ضغط الدم في الصباح بعد الاستيقاظ بربع ساعة، وتدوينها في سجلك الطبي بالتطبيق لمراجعتها معك في كشفك القادم.',
    'image' => '/images/dlinic/daily_tip_heart.png',
])

<section class="space-y-2.5">

    <!-- Header -->
    <div class="flex items-center gap-1.5 px-1">
        <span class="material-symbols-outlined text-[18px] text-[#0875D1]">lightbulb</span>
        <h2 class="text-xs font-black text-dlinic-text tracking-tight">نصيحة {{ $doctorName }} لليوم</h2>
    </div>

    <!-- The Card -->
    <div class="bg-dlinic-card rounded-2xl p-3.5 border border-dlinic-border shadow-2xs space-y-2.5 transition-colors">
        <div class="flex items-start gap-3">
            <!-- Heart / Medical Tip Photo -->
            <div class="w-16 h-16 rounded-xl overflow-hidden shrink-0 border border-dlinic-border shadow-2xs">
                <img src="{{ $image }}" alt="نصيحة طبية" class="w-full h-full object-cover" />
            </div>

            <!-- Content -->
            <div class="min-w-0 flex-1 space-y-1">
                <h3 class="text-xs font-bold text-dlinic-text leading-snug">{{ $title }}</h3>
                <p class="text-[10px] text-dlinic-muted leading-relaxed">
                    {{ $description }}
                </p>
            </div>
        </div>

        <!-- Footer Row: Doctor Badge + Share -->
        <div class="pt-2 border-t border-dlinic-border/60 flex items-center justify-between">
            <div class="flex items-center gap-1 text-[10px] font-bold text-[#0759A8] dark:text-[#38B5F2]">
                <span>{{ $doctorName }}</span>
                <span class="material-symbols-outlined text-[14px] text-[#0875D1]">verified</span>
            </div>

            <button type="button" aria-label="مشاركة النصيحة" class="flex items-center gap-1 text-[10px] text-dlinic-muted hover:text-[#0875D1] transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[14px]">share</span>
                <span>مشاركة</span>
            </button>
        </div>
    </div>

</section>
