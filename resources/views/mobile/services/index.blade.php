@php
    // بيانات الخدمات والباقات (يمكن أن تأتي من Controller أو Database)
    $services = [
        [
            'id' => 1,
            'is_package' => false,
            'title' => 'كشف استشاري + رسم قلب (ECG)',
            'description' => 'فحص سريري شامل وتخطيط كهربائي للقلب',
            'price' => '400 ج.م',
            'duration' => 'مدة الكشف: 25 دقيقة',
            'inclusion' => 'يشمل قياس الضغط ونسبة الأكسجين',
            'booking_url' => '/mobile/booking?service_id=1',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 2,
            'is_package' => false,
            'title' => 'موجات صوتية على القلب (إيكو دقيق)',
            'description' => 'تقييم صمامات القلب وكفاءة عضلة القلب (EF)',
            'price' => '650 ج.م',
            'duration' => 'مدة الفحص: 30 دقيقة',
            'inclusion' => 'تقرير مفصل فوري وصور ملونة',
            'booking_url' => '/mobile/booking?service_id=2',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 3,
            'is_package' => false,
            'title' => 'جهاز هولتر لمراقبة النبض (Holter ECG)',
            'description' => 'كشف الخفقان واضطرابات النبض المتقطعة',
            'price' => '850 ج.م',
            'duration' => 'تسجيل متواصل 48 ساعة',
            'inclusion' => 'تركيب ومتابعة بالعيادة والمنزل',
            'booking_url' => '/mobile/booking?service_id=3',
            'button_text' => 'حجز موعد'
        ],
        [
            'id' => 4,
            'is_package' => true,
            'badge' => 'الأكثر طلباً ⭐',
            'title' => 'باقة الاطمئنان الشاملة لصحة القلب',
            'description' => 'كشف استشاري + إيكو + رسم قلب + تحاليل الدهون والسكر',
            'price' => '1,200 ج.م',
            'old_price' => '1,550 ج.م',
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
            <a href="/mobile/home" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors active:scale-95 cursor-pointer shadow-2xs">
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

    <!-- 2. Dynamic Scrollable Services & Packages Feed -->
    <div class="p-4 space-y-3.5 pb-20 text-right select-none">
        @foreach ($services as $service)
            <x-mobile.services.service-card :service="$service" />
        @endforeach
    </div>

</x-mobile.layout>
