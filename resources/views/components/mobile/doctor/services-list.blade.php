@props([
    'title' => 'الخدمات التخصصية',
    'services' => [
        [
            'id' => 1,
            'slug' => 'ecg',
            'title' => 'تخطيط القلب (ECG)',
            'description' => 'فحص دقيق لكهرباء ونبضات القلب',
            'full_description' => 'فحص تشخيصي غير جراحي يسجل النشاط الكهربائي لعضلة القلب بدقة فائقة عبر أقطاب استشعار متطورة، ويساعد على كشف اضطرابات النبض ونقص تروية الشرايين التاجية وتضخم عضلة القلب.',
            'duration' => '15 دقيقة',
            'price' => '150 ر.س',
            'instructions' => [
                'تجنب تناول المشروبات المنبهة (الشاي والقهوة ومشروبات الطاقة) قبل الفحص بساعتين.',
                'ارتداء ملابس مريحة من قطعتين يسهل معها كشف الصدر والمعصمين.',
                'إبلاغ الطبيب بأي أدوية قلبية أو مهدئة تتناولها بانتظام.',
            ],
            'icon' => 'monitor_heart',
            'type' => 'primary',
            'booking_url' => '/booking?service=ecg',
        ],
        [
            'id' => 2,
            'slug' => 'stress-test',
            'title' => 'اختبار المجهود',
            'description' => 'تقييم كفاءة القلب والشرايين أثناء الجهد',
            'full_description' => 'فحص متقدم لقياس استجابة القلب والشرايين للجهد البدني المتزايد على جهاز السير الكهربائي تحت إشراف طبي دقيق مع تسجيل مستمر لضغط الدم والتخطيط القلبي لكشف أي قصور شرياني خفي.',
            'duration' => '30 دقيقة',
            'price' => '350 ر.س',
            'instructions' => [
                'ارتداء حذاء وملابس رياضية مريحة ومناسبة للمشي والركض.',
                'تجنب الوجبات الثقيلة قبل الفحص بـ 3 ساعات.',
                'استشارة الطبيب المعالج بشأن إيقاف أدوية حاصرات بيتا قبل الفحص بيوم إن لزم الأمر.',
            ],
            'icon' => 'directions_run',
            'type' => 'accent',
            'booking_url' => '/booking?service=stress-test',
        ],
        [
            'id' => 3,
            'slug' => 'cardiac-consultation',
            'title' => 'استشارة قلبية شاملة',
            'description' => 'تشخيص إكلينيكي متكامل وخطة علاجية مخصصة',
            'full_description' => 'جلسة استشارية إكلينيكية متكاملة تشمل الفحص السريري الدقيق للقلب وسماع الأصوات الصمامية وقياس الضغط، مع مراجعة شاملة للتاريخ المرضي والتحاليل السابقة وبناء خطة علاجية مخصصة.',
            'duration' => '25 دقيقة',
            'price' => '200 ر.س',
            'instructions' => [
                'إحضار كافة الفحوصات والتحاليل الطبية والتقارير السابقة إن وجدت.',
                'إحضار قائمة بجميع الأدوية الحالية مع جرعاتها اليومية.',
            ],
            'icon' => 'stethoscope',
            'type' => 'primary',
            'booking_url' => '/booking?service=cardiac-consultation',
        ],
    ]
])

{{--
    ==============================================================================
    🌟 Doctor Specialized Services List Component
    Dynamic list of clinic services with interactive glow styling & modal trigger.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <x-mobile.section-title
        :title="$title"
        icon="medical_services"
    />

    <div class="grid grid-cols-1 gap-2.5">
        @foreach ($services as $service)
            @php
                $isAccent = ($service['type'] ?? 'primary') === 'accent';
                $glowClass = $isAccent ? 'clinic-glow-accent' : 'clinic-glow-primary';
                $softBg = $isAccent ? 'bg-clinic-accent-soft text-clinic-accent border-clinic-accent/25' : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/25';
                $hoverText = $isAccent ? 'group-hover:text-clinic-accent' : 'group-hover:text-clinic-primary';
            @endphp
            <div class="{{ $glowClass }} rounded-2xl p-3.5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all duration-200 group cursor-pointer active:scale-[0.99]"
                 data-service-card
                 data-service-json="{{ json_encode($service, JSON_UNESCAPED_UNICODE) }}"
                 role="button"
                 tabindex="0"
                 aria-label="عرض تفاصيل {{ $service['title'] }}">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl {{ $softBg }} flex items-center justify-center border shadow-2xs group-hover:scale-105 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-[22px]">{{ $service['icon'] }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-black text-clinic-text {{ $hoverText }} transition-colors block leading-tight">{{ $service['title'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ $service['description'] }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-7 h-7 rounded-full {{ $isAccent ? 'bg-clinic-accent-soft text-clinic-accent' : 'bg-clinic-primary-soft text-clinic-primary' }} flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
