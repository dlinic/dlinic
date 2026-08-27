@props([
    'name' => 'د. أحمد خليل',
    'specialty' => 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    'experience' => '15+',
    'cases' => '10k+',
    'rating' => '4.9',
])

<div class="bg-gradient-to-b from-clinic-card via-clinic-card to-clinic-bg border border-clinic-border/70 rounded-3xl p-4.5 relative overflow-hidden shadow-sm space-y-3.5">
    <!-- خلفيات ضوئية ناعمة -->
    <div class="absolute -top-10 -right-10 w-36 h-36 bg-clinic-primary/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col items-center text-center space-y-2.5">
        <!-- صورة الطبيب الدائرية الأنيقة بحجم منضبط ومثالي -->
        <div class="relative group flex-shrink-0">
            <div class="w-24 h-24 rounded-full p-1 bg-gradient-to-tr from-clinic-primary via-blue-500 to-indigo-500 shadow-md flex items-center justify-center">
                <div class="w-full h-full rounded-full overflow-hidden border-2 border-clinic-card bg-clinic-bg">
                    <img src="{{ $avatar }}" alt="{{ $name }}" class="w-full h-full object-cover rounded-full" />
                </div>
            </div>
            <span class="absolute bottom-0 right-0 px-2 py-0.5 rounded-full bg-clinic-primary text-white text-[9px] font-black border-2 border-clinic-card shadow-xs flex items-center gap-0.5">
                <span class="material-symbols-outlined text-[11px]">verified</span>
                <span>موثق</span>
            </span>
        </div>

        <!-- اسم وتخصص الطبيب -->
        <div class="space-y-0.5">
            <h2 class="text-lg font-black text-clinic-text tracking-tight">{{ $name }}</h2>
            <p class="text-xs font-bold text-clinic-primary">{{ $specialty }}</p>
        </div>

        <!-- شارات البورد والاعتمادات الطبية الفاخرة -->
        <div class="flex items-center gap-1.5 justify-center flex-wrap">
            <a href="/mobile/doctor-credentials" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 shadow-2xs cursor-pointer hover:bg-clinic-primary hover:text-white transition-all">
                <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                <span>البورد الأمريكي</span>
            </a>
            <a href="/mobile/doctor-credentials" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 shadow-2xs cursor-pointer hover:bg-clinic-primary hover:text-white transition-all">
                <span class="material-symbols-outlined text-[12px]">school</span>
                <span>زمالة طب القلب</span>
            </a>
        </div>

        <!-- شريط الإحصائيات السريعة -->
        <div class="grid grid-cols-3 gap-2 w-full pt-2 border-t border-clinic-border/60">
            <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center">
                <span class="text-xs font-black text-clinic-text font-mono">{{ $experience }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">سنوات خبرة</span>
            </div>
            <a href="/mobile/doctor-credentials" class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center cursor-pointer hover:border-clinic-primary transition-all">
                <div class="flex items-center gap-0.5 text-clinic-primary justify-center">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    <span class="text-xs font-black font-mono">استشاري</span>
                </div>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">بورد معتمد</span>
            </a>
            <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center">
                <span class="text-xs font-black text-clinic-text font-mono">{{ $cases }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">حالة ناجحة</span>
            </div>
        </div>
    </div>
</div>
