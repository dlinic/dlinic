@props([
    'title' => 'الخدمات التخصصية والفحوصات',
    'services' => [
        [
            'id' => 1,
            'slug' => 'ecg',
            'title' => 'تخطيط القلب الرقمي (ECG)',
            'description' => 'فحص دقيق لكهرباء ونبضات القلب الفورية',
            'full_description' => 'فحص تشخيصي غير جراحي يسجل النشاط الكهربائي لعضلة القلب بدقة فائقة عبر أقطاب استشعار متطورة، ويساعد على كشف اضطرابات النبض ونقص تروية الشرايين التاجية وتضخم عضلة القلب.',
            'duration' => '15 دقيقة',
            'price' => '350 ج.م',
            'instructions' => [
                'تجنب تناول المشروبات المنبهة (الشاي والقهوة) قبل الفحص بساعتين.',
                'ارتداء ملابس مريحة من قطعتين يسهل معها كشف الصدر والمعصمين.',
                'إبلاغ الطبيب بأي أدوية قلبية تتناولها بانتظام.'
            ],
            'icon' => 'ecg_heart',
            'type' => 'primary',
            'booking_url' => '/mobile/booking?service_id=1'
        ],
        [
            'id' => 2,
            'slug' => 'stress-test',
            'title' => 'اختبار المجهود وسريان الشرايين',
            'description' => 'تقييم أداء القلب والشرايين أثناء الجهد',
            'full_description' => 'فحص متقدم لقياس استجابة القلب والشرايين للجهد البدني المتزايد على جهاز السير الكهربائي تحت إشراف طبي دقيق مع تسجيل مستمر لضغط الدم والتخطيط القلبي لكشف أي قصور شرياني خفي.',
            'duration' => '30 دقيقة',
            'price' => '750 ج.م',
            'instructions' => [
                'ارتداء حذاء وملابس رياضية مريحة ومناسبة للمشي والركض.',
                'تجنب الوجبات الثقيلة قبل الفحص بـ 3 ساعات.',
                'استشارة الطبيب بشأن إيقاف أدوية حاصرات بيتا قبل الفحص إن لزم الأمر.'
            ],
            'icon' => 'directions_run',
            'type' => 'primary',
            'booking_url' => '/mobile/booking?service_id=2'
        ],
        [
            'id' => 3,
            'slug' => 'cardiac-consultation',
            'title' => 'استشارة قلبية شاملة وفحص سريري',
            'description' => 'تشخيص متكامل وخطة علاجية مخصصة',
            'full_description' => 'جلسة استشارية إكلينيكية متكاملة تشمل الفحص السريري الدقيق للقلب وسماع الأصوات الصمامية وقياس الضغط، مع مراجعة شاملة للتاريخ المرضي والتحاليل وبناء خطة علاجية مخصصة.',
            'duration' => '25 دقيقة',
            'price' => '450 ج.م',
            'instructions' => [
                'إحضار كافة الفحوصات والتحاليل الطبية والتقارير السابقة إن وجدت.',
                'إحضار قائمة بجميع الأدوية الحالية مع جرعاتها اليومية.'
            ],
            'icon' => 'health_and_safety',
            'type' => 'primary',
            'booking_url' => '/mobile/booking?service_id=3'
        ]
    ]
])

<section class="space-y-2.5 text-right">
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[16px]">stethoscope</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">{{ $title }}</h3>
        </div>
        <a href="/mobile/services" class="text-[10px] font-bold text-clinic-primary hover:underline">عرض الكل</a>
    </div>

    <div class="space-y-2">
        @foreach ($services as $service)
            <div class="bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-between shadow-2xs transition-all group cursor-pointer active:scale-[0.99]"
                 data-service-card
                 data-service-json="{{ json_encode($service, JSON_UNESCAPED_UNICODE) }}"
                 role="button"
                 tabindex="0"
                 title="اضغط لمعرفة تفاصيل الفحص والتعليمات">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0 group-hover:scale-105 transition-transform">
                        <span class="material-symbols-outlined text-[18px]">{{ $service['icon'] }}</span>
                    </div>
                    <div class="text-right">
                        <h4 class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors">{{ $service['title'] }}</h4>
                        <p class="text-[10px] text-clinic-muted mt-0.5">{{ $service['description'] }}</p>
                    </div>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all shrink-0">chevron_left</span>
            </div>
        @endforeach
    </div>
</section>
