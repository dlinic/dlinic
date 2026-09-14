@php
    // بيانات الخدمات والباقات الطبية المتخصصة
    $services = [
        [
            'id' => 1,
            'is_package' => false,
            'category' => 'consultations',
            'icon' => 'stethoscope',
            'title' => 'كشف استشاري + رسم قلب (ECG)',
            'description' => 'فحص سريري شامل وتخطيط كهربائي للقلب',
            'full_description' => 'كشف سريري دقيق بواسطة استشاري أمراض القلب والأوعية الدموية، يتضمن الفحص بالسماعة الطبية وقياس العلامات الحيوية بدقة مع إجراء تخطيط كهربائي فوري للقلب لتقييم انتظام ضربات القلب وسلامة التوصيل الكهربائي.',
            'price' => '400 ج.م',
            'duration' => 'مدة الكشف: 25 دقيقة',
            'inclusion' => 'يشمل قياس الضغط ونسبة الأكسجين',
            'instructions' => [
                'إحضار كافة التقارير الطبية والتحاليل السابقة إن وجدت.',
                'تسجيل قائمة الأدوية الحالية ومواعيد تناولها بدقة.',
                'لا يتطلب الفحص أي صيام أو تحضيرات معقدة.'
            ],
            'booking_url' => '/mobile/booking?service_id=1',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 2,
            'is_package' => false,
            'category' => 'diagnostics',
            'icon' => 'monitor_heart',
            'title' => 'موجات صوتية على القلب (إيكو دقيق)',
            'description' => 'تقييم صمامات القلب وكفاءة عضلة القلب (EF)',
            'full_description' => 'فحص متقدم غير جراحي باستخدام أحدث أجهزة الموجات فوق الصوتية الدوبلرية لتقييم كفاءة الضخ لعضلة القلب، فحص حركة الصمامات الأربعة، ورصد أي ارتخاء أو ضيق أو تجمع سوائل حول غشاء التامور بدقة فائقة.',
            'price' => '650 ج.م',
            'duration' => 'مدة الفحص: 30 دقيقة',
            'inclusion' => 'تقرير مفصل فوري وصور ملونة',
            'instructions' => [
                'ارتداء ملابس مريحة ذات قطعتين يسهل فك الجزء العلوي منها.',
                'تجنب وضع أي كريمات أو زيوت طبية على منطقة الصدر في يوم الفحص.',
                'الفحص آمن 100% وخالٍ تماماً من أي إشعاع أو ألم.'
            ],
            'booking_url' => '/mobile/booking?service_id=2',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 3,
            'is_package' => false,
            'category' => 'diagnostics',
            'icon' => 'ecg_heart',
            'title' => 'جهاز هولتر لمراقبة النبض (Holter ECG)',
            'description' => 'كشف الخفقان واضطرابات النبض المتقطعة',
            'full_description' => 'جهاز رقمي خفيف الوزن يتم تركيبه وتثبيته على الصدر لتسجيل النبضات الكهربائية بشكل متواصل على مدار 48 ساعة كاملة أثناء ممارسة حياتك اليومية والنوم، لرصد النوبات المتقطعة التي لا تظهر أثناء الكشف العادي.',
            'price' => '850 ج.م',
            'duration' => 'تسجيل متواصل 48 ساعة',
            'inclusion' => 'تركيب ومتابعة بالعيادة والمنزل',
            'instructions' => [
                'الاستحمام قبل الموعد مباشرة، حيث يمنع تعريض الجهاز أو مجسات الصدر للماء طوال فترة الـ 48 ساعة.',
                'ممارسة الأنشطة اليومية المعتادة وكتابة وقت أي أعراض خفقان في مذكرة الأعراض المسلمة لك.',
                'تجنب المرور من البوابات الأمنية الحساسة أو استخدام البطاطين الكهربائية أثناء ارتداء الجهاز.'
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
            'savings' => 'وفر 350 ج.م',
            'title' => 'باقة الاطمئنان الشاملة لصحة القلب',
            'description' => 'كشف استشاري + إيكو + رسم قلب + تحاليل الدهون والسكر',
            'full_description' => 'الفحص الشامل الأفضل لوقاية القلب والاطمئنان التام على صحة الشرايين، يجمع بين الكشف السريري المطول مع الاستشاري، فحص الإيكو التلفزيوني عالي الدقة، تخطيط القلب الرقمي، بالإضافة إلى تحاليل السكر التراكمي والكوليسترول الكامل ووظائف الكبد والكلى.',
            'price' => '1,200 ج.م',
            'old_price' => '1,550 ج.م',
            'inclusion' => 'يشمل كافة الفحوصات والتقرير الفوري',
            'instructions' => [
                'الصيام لمدة 8 إلى 10 ساعات قبل الموعد لتحاليل الدهون والسكر (يسمح بشرب الماء فقط).',
                'تناول أدوية الضغط اليومية كالمعتاد بقليل من الماء ما لم ينصح الطبيب بغير ذلك.',
                'استلام كافة النتائج والتقرير الطبي الشامل في نفس اليوم قبل المغادرة.'
            ],
            'booking_url' => '/mobile/booking?package=pkg-cardio-full',
            'button_text' => 'حجز الباقة'
        ],
    ];
@endphp

<x-mobile.layout :activeTab="'home'">
    <x-slot:title>خدمات وباقات العيادة - د. أحمد</x-slot:title>

    <!-- 1. Header Bar matching Storybook 1:1 -->
    <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none">
        <div class="flex items-center gap-3">
            <a href="/mobile/home"
               class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors active:scale-95 cursor-pointer shadow-2xs">
                <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
            <div class="text-right">
                <h1 class="text-sm font-extrabold text-clinic-text leading-tight">خدمات وباقات العيادة</h1>
                <p class="text-[10px] text-clinic-muted font-bold mt-0.5">رعاية القلب والأوعية الدموية المتخصصة</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <!-- Dark / Light Mode Toggle Button -->
            <button id="theme-toggle-btn"
                    type="button"
                    title="تبديل الوضع الليلي"
                    aria-label="تبديل الوضع الليلي"
                    class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[19px] transition-transform duration-300" id="theme-icon">dark_mode</span>
            </button>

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

