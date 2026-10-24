@props([
    'name' => 'د. سارة أحمد حسن',
    'specialty' => 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    'experience' => '15+ سنة',
    'degree' => 'استشاري',
    'branchesCount' => '2 فرع',
])

<div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden transition-all text-center">
    <div class="flex flex-col items-center text-center space-y-2.5">

        <!-- صورة الطبيب الدائرية بحجم مثالي مع شارة التواجد الحي -->
        <div class="relative shrink-0 mx-auto">
            <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                <img src="{{ $avatar }}" alt="{{ $name }}" class="w-full h-full object-cover rounded-full"/>
            </div>
            <!-- نقطة التواجد المباشر بالعيادة -->
            <span class="absolute bottom-0.5 right-0.5 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card" title="متواجد بالعيادة"></span>
        </div>

        <!-- اسم وتخصص الطبيب مع علامة التوثيق المعتمدة -->
        <div class="space-y-0.5">
            <div class="flex items-center justify-center gap-1.5">
                <h1 class="text-base font-black text-clinic-text tracking-tight">{{ $name }}</h1>
                <span class="material-symbols-outlined text-[18px] text-clinic-primary fill shrink-0" aria-hidden="true" title="طبيب معتمد">verified</span>
            </div>
            <p class="text-xs font-bold text-clinic-primary">{{ $specialty }}</p>
        </div>

        <!-- بادجات الاعتمادات والفروع المنظمة في صفين متوازنين -->
        <div class="flex flex-col items-center gap-1.5 justify-center">
            <div class="flex items-center gap-1.5 justify-center">
                <span class="px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60 text-[10px]">
                    #8472
                </span>
                <span
                    class="px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 text-[10px] flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px] text-clinic-primary">location_on</span>
                    <span>عيادة المعادي والتجمع</span>
                </span>
            </div>
            <div class="flex items-center gap-1.5 justify-center">
                <a href="/mobile/booking/doctor-certificates"
                   class="px-2.5 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold border border-clinic-primary/20 text-[10px] flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                    <span>البورد الأمريكي</span>
                </a>
                <a href="/mobile/booking/doctor-certificates"
                   class="px-2.5 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold border border-clinic-primary/20 text-[10px] flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[12px]">school</span>
                    <span>زمالة طب القلب</span>
                </a>
            </div>
        </div>

        <!-- شريط البيانات الثلاثي الموحد -->
        <div class="grid grid-cols-3 gap-2 w-full pt-3 px-0.5 border-t border-clinic-border/60">
            <!-- 1. سنوات الخبرة -->
            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary font-mono">{{ $experience }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">الخبرة الطبية</span>
            </div>

            <!-- 2. الدرجة العلمية -->
            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary">{{ $degree }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">الدرجة العلمية</span>
            </div>

            <!-- 3. فروع العيادة -->
            <div
                class="bg-clinic-bg-subtle/80 dark:bg-clinic-bg-subtle/50 rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                <span class="text-xs font-black text-clinic-primary font-mono">{{ $branchesCount }}</span>
                <span class="text-[9px] font-bold text-clinic-muted mt-0.5">فروع العيادة</span>
            </div>
        </div>
    </div>
</div>
