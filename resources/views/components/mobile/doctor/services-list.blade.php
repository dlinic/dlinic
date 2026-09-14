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

<section class="space-y-3 text-right">
    <x-mobile.section-title
        :title="$title"
        icon="stethoscope"
        actionText="عرض الكل"
        actionHref="/mobile/services"
    />

    <div class="space-y-3">
        @foreach ($services as $service)
            <div
                class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:border-clinic-primary/40 cursor-pointer"
                data-service-card
                data-service-json="{{ json_encode($service, JSON_UNESCAPED_UNICODE) }}"
                role="button"
                tabindex="0">
                <div class="flex justify-between items-start gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div
                            class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs mt-0.5">
                            <span class="material-symbols-outlined text-[20px]">{{ $service['icon'] ?? 'medical_services' }}</span>
                        </div>
                        <div class="text-right min-w-0">
                            <h3 class="text-xs font-black text-clinic-text hover:text-clinic-primary transition-colors tracking-tight">{{ $service['title'] }}</h3>
                            <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed line-clamp-2 font-medium">{{ $service['description'] }}</p>
                        </div>
                    </div>

                    <!-- السعر والمدة ع الشمال -->
                    <div class="text-left shrink-0">
                        <span class="text-sm font-black text-clinic-primary font-mono block">{{ $service['price'] }}</span>
                        @if (!empty($service['duration']))
                            <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $service['duration'] }}</span>
                        @endif
                    </div>
                </div>

                <!-- الشريط السفلي المطابق تماماً لشاشة الخدمات -->
                <div
                    class="bg-clinic-bg-subtle/70 dark:bg-clinic-bg-subtle/40 p-2.5 rounded-xl flex items-center justify-between text-xs border border-clinic-border/60">
                    <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">check_circle</span>
                        <span>يشمل تقرير طبي فوري ومتابعة</span>
                    </span>
                    <a href="{{ $service['booking_url'] ?? '/mobile/booking' }}"
                       onclick="event.stopPropagation()"
                       class="px-3.5 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer">
                        حجز موعد
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
