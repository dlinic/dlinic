@php
    // بيانات الخدمات والباقات الطبية المتخصصة لعيادة طب الأطفال وحديثي الولادة
    $services = [
        [
            'id' => 1,
            'is_package' => false,
            'category' => 'consultations',
            'icon' => 'stethoscope',
            'title' => 'كشف استشاري طب الأطفال وحديثي الولادة',
            'description' => 'فحص سريري شامل ومتابعة معدلات النمو والتطور',
            'full_description' => 'كشف سريري دقيق بواسطة استشاري أول طب الأطفال وحديثي الولادة، يتضمن فحص الصدر بالسماعة الطبية، فحص الحلق والأذنين، قياس الوزن والطول ومحيط الرأس ومطابقتها مع منحنيات النمو المعتمدة من منظمة الصحة العالمية (WHO).',
            'price' => '350 ج.م',
            'duration' => 'مدة الكشف: 25 دقيقة',
            'inclusion' => 'يشمل قياس الوزن والطول ونسبة الأكسجين',
            'instructions' => [
                'إحضار كراسة التطعيمات وأي تقارير طبية أو تحاليل سابقة للطفل.',
                'تسجيل أي أعراض أو تغيرات في الشهية ونمط النوم لدى الطفل.',
                'يفضل إرضاع الطفل أو تهدئته قبل موعد الكشف بربع ساعة.'
            ],
            'booking_url' => '/mobile/booking?service_id=1',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 2,
            'is_package' => false,
            'category' => 'diagnostics',
            'icon' => 'child_care',
            'title' => 'فحص وتقييم الأطفال المبتسرين وحديثي الولادة',
            'description' => 'متابعة الصفراء، ردود الأفعال، وتوجيه الرضاعة',
            'full_description' => 'فحص متخصص ودقيق للمواليد والخدج يشمل قياس نسبة الصفراء عن طريق الجلد بدون وخز، تقييم ردود الأفعال العصبية والحركية الأولية، فحص السرة والوزن، وتوجيه الأم لأفضل ممارسات الرضاعة الطبيعية السليمة.',
            'price' => '400 ج.م',
            'duration' => 'مدة الفحص: 30 دقيقة',
            'inclusion' => 'قياس الصفراء عبر الجلد + تقرير فحص المواليد',
            'instructions' => [
                'إحضار تقرير الخروج من المستشفى أو الحضانة في حال الولادة المبكرة.',
                'إحضار ملابس إضافية مريحة وحفاضات للطفل أثناء الزيارة.',
                'الفحص آمن وغير مؤلم إطلاقاً للطفل حديث الولادة.'
            ],
            'booking_url' => '/mobile/booking?service_id=2',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 3,
            'is_package' => false,
            'category' => 'diagnostics',
            'icon' => 'pulmonology',
            'title' => 'جلسة استنشاق ورعاية حساسية الصدر (Nebulizer)',
            'description' => 'علاج النزلات الشعبية وضيق التنفس وسرعة النبض',
            'full_description' => 'جلسة استنشاق متطورة باستخدام أحدث أجهزة النيبولايزر الطبية فائقة الهدوء المخصصة للأطفال، لتوسيع الشعب الهوائية وإذابة البلغم وعلاج نوبات الربو الشعبي، تحت إشراف طبي مباشر مع قياس تشبع الأكسجين بدقة.',
            'price' => '200 ج.م',
            'duration' => 'مدة الجلسة: 20 دقيقة',
            'inclusion' => 'يشمل المحلول الطبي المعقم والماسك الخاص بالطفل',
            'instructions' => [
                'تجنب إطعام الطفل وجبة دسمة قبل الجلسة مباشرة لتفادي القيء أثناء الاستنشاق.',
                'تسجيل نوع وتكرار بخاخات الصدر أو الأدوية الوقائية الحالية للطفل.',
                'يتم تسليم ماسك طبي معقم وجديد خاص بالطفل للاستخدام الدائم.'
            ],
            'booking_url' => '/mobile/booking?service_id=3',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 4,
            'is_package' => true,
            'category' => 'packages',
            'icon' => 'verified_user',
            'badge' => 'الأكثر طلباً',
            'savings' => 'وفر 250 ج.م',
            'title' => 'باقة الاطمئنان الشاملة لصحة الطفل والتطعيمات',
            'description' => 'كشف استشاري + تحليل صورة دم كاملة + منحنيات النمو',
            'full_description' => 'الفحص الشامل الأمثل للاطمئنان على صحة وتطور طفلك، يجمع بين الكشف السريري الشامل مع الاستشاري، تقييم التطور الحركي واللغوي، تحاليل صورة الدم الكاملة (CBC) ومخزون الحديد وفيتامين د ومستوى الكالسيوم، ومراجعة جدول التطعيمات.',
            'price' => '850 ج.م',
            'old_price' => '1,100 ج.م',
            'inclusion' => 'يشمل الكشف والتحاليل وتقرير النمو المعتمد',
            'instructions' => [
                'لا يشترط الصيام للأطفال الرضع؛ ويفضل الصيام لساعتين فقط للأطفال فوق سن 3 سنوات.',
                'إحضار سجل التطعيمات الدوري لمراجعته وإدراج التطعيمات الإضافية الموصى بها.',
                'استلام النتائج والتقرير الطبي الشامل في نفس اليوم مع متابعة مجانية للنتائج.'
            ],
            'booking_url' => '/mobile/booking?package=pkg-child-full',
            'button_text' => 'حجز الباقة'
        ],
    ];
@endphp

<x-mobile.layout :activeTab="'home'">
    <x-slot:title>خدمات وباقات العيادة - د. سارة</x-slot:title>

    <!-- 1. Header Bar matching Storybook 1:1 -->
    <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none">
        <div class="flex items-center gap-3">
            <a href="/mobile/home"
               class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors active:scale-95 cursor-pointer shadow-2xs">
                <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
            <div class="text-right">
                <h1 class="text-sm font-extrabold text-clinic-text leading-tight">خدمات وباقات العيادة</h1>
                <p class="text-[10px] text-clinic-muted font-bold mt-0.5">رعاية الأطفال وحديثي الولادة المتخصصة</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <!-- Side Drawer Toggle Button -->
            <button id="hamburger-menu-btn"
                    data-drawer-toggle
                    type="button"
                    title="القائمة الرئيسية"
                    aria-label="فتح القائمة الجانبية"
                    class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
            </button>
        </div>
    </header>

    <!-- 🌟 Real-time Category Filter Chips with Drag & Horizontal Scroll Support -->
    <div class="relative px-4 pt-3 pb-1">
        <div id="category-filters-container"
             class="flex items-center gap-2 overflow-x-auto hide-scrollbar select-none cursor-grab active:cursor-grabbing scroll-smooth overscroll-x-contain py-1"
             style="-webkit-overflow-scrolling: touch; scrollbar-width: none;">
            <button type="button" data-filter="all"
                    class="service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-primary text-white border-transparent cursor-pointer">
                الكل (4)
            </button>
            <button type="button" data-filter="consultations"
                    class="service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer">
                كشوفات واستشارات
            </button>
            <button type="button" data-filter="diagnostics"
                    class="service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer">
                فحوصات وأجهزة
            </button>
            <button type="button" data-filter="packages"
                    class="service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer">
                باقات شاملة ⭐
            </button>
        </div>
    </div>

    <!-- 2. Dynamic Scrollable Services & Packages Feed -->
    <div class="p-4 space-y-3.5 pb-20 text-right select-none">
        @foreach ($services as $service)
            <x-mobile.services.service-card :service="$service"/>
        @endforeach
    </div>

    <!-- 3. Specialized Service Details & Instructions Bottom Sheet Modal -->
    <x-slot:modals>
        <x-mobile.doctor.service-modal/>
    </x-slot:modals>

    @push('scripts')
        @vite(['resources/js/mobile/pages/servicesPage.js'])
    @endpush

</x-mobile.layout>

