@props([
    'bio' => 'د. أحمد خليل استشاري رائد في أمراض القلب والأوعية الدموية بخبرة تتجاوز 15 عاماً. متخصص في التشخيص المبكر وعلاج أمراض الشرايين التاجية، قصور عضلة القلب، وارتفاع ضغط الدم المزمن. حاصل على البورد الأمريكي والزمالة الكندية، ويسعى دائماً لتقديم رعاية طبية متكاملة وفق أحدث البروتوكولات الإكلينيكية العالمية لضمان سلامة مرضاه.'
])

<section class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3 relative overflow-hidden text-right">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary" aria-hidden="true">medical_information</span>
            <h3 class="text-xs font-extrabold text-clinic-text tracking-tight">نبذة عن الطبيب</h3>
        </div>
        <span class="text-[9px] font-bold text-clinic-muted px-2 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/50">سيرة مهنية</span>
    </div>

    <p class="text-[11px] text-clinic-muted leading-relaxed text-justify font-medium">
        {{ $bio }}
    </p>

    <!-- مجالات التميز الإكلينيكي الدقيقة بتصميم كروت متناسقة -->
    <div class="pt-3 border-t border-clinic-border/60 space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-black text-clinic-text flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary">verified</span>
                <span>مجالات التميز الدقيقة</span>
            </span>
            <span class="text-[9px] font-bold text-clinic-muted">تخصصات إكلينيكية</span>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <!-- 1. قسطرة الشرايين -->
            <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">ecg</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">قسطرة الشرايين</span>
            </div>

            <!-- 2. قصور عضلة القلب -->
            <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">cardiology</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">قصور عضلة القلب</span>
            </div>

            <!-- 3. اضطراب النبض -->
            <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">monitor_heart</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">اضطراب النبض</span>
            </div>

            <!-- 4. إيكو القلب المتطور -->
            <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">vital_signs</span>
                </div>
                <span class="text-[10px] font-extrabold text-clinic-text truncate">إيكو القلب المتطور</span>
            </div>
        </div>
    </div>
</section>
