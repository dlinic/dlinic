@props([
    'bio' => 'د. أحمد خليل استشاري رائد في أمراض القلب والأوعية الدموية بخبرة تتجاوز 15 عاماً. متخصص في التشخيص المبكر وعلاج أمراض الشرايين التاجية، قصور عضلة القلب، وارتفاع ضغط الدم المزمن. حاصل على البورد الأمريكي والزمالة الكندية، ويسعى دائماً لتقديم رعاية طبية متكاملة وفق أحدث البروتوكولات الإكلينيكية العالمية لضمان سلامة مرضاه.'
])

<section class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-xs space-y-2.5 relative overflow-hidden text-right">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[16px]">medical_information</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">نبذة عن الطبيب</h3>
        </div>
        <span class="text-[9px] font-bold text-clinic-muted px-2 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/50">سيرة مهنية</span>
    </div>

    <p class="text-[11px] text-clinic-muted leading-relaxed text-justify font-medium">
        {{ $bio }}
    </p>
</section>
