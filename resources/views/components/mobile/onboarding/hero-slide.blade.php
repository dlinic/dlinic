@props([
    'slides' => [
        [
            'id' => 1,
            'image' => 'https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=500&auto=format&fit=crop&q=80',
            'featureName' => 'حجز كشف عيادة',
            'featureSubtitle' => 'المعادي • التجمع الخامس',
            'title' => 'احجز موعدك <span class="text-clinic-primary font-black">بدون انتظار</span> في أي فرع',
            'description' => 'اختر التوقيت والفرع الأنسب لك، وتابع دورك في طابور العيادة اللحظي بالدقيقة عبر هاتفك مباشرة.',
            'icon' => 'calendar_add_on',
        ],
        [
            'id' => 2,
            'image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=500&auto=format&fit=crop&q=80',
            'featureName' => 'تواصل ورعاية مستمرة',
            'featureSubtitle' => 'إرشادات ومتابعة الفحوصات',
            'title' => 'تواصل مع العيادة <span class="text-clinic-primary font-black">واستلم إرشاداتك</span> الطبية',
            'description' => 'تواصل مباشر مع العيادة لإرسال الفحوصات والتحاليل ومتابعة التعليمات الطبية بعد الكشف بكل سهولة.',
            'icon' => 'chat_bubble',
        ],
        [
            'id' => 3,
            'image' => 'https://images.unsplash.com/photo-1584515979956-d9f6e5d09982?w=500&auto=format&fit=crop&q=80',
            'featureName' => 'ملفك الصحي والروشتات',
            'featureSubtitle' => 'متابعة حية للضغط والنبض',
            'title' => 'روشتاتك وسجلك <span class="text-clinic-primary font-black">الطبي</span> في مكان واحد',
            'description' => 'سجل قراءات الضغط والنبض اليومية، واستلم تنبيهات بمواعيد الجرعات واطلب تكرار العلاج بسهولة.',
            'icon' => 'clinical_notes',
        ],
    ]
])

{{--
    ==============================================================================
    🌟 Onboarding Interactive Hero Slider Component (Clean & Premium Medical UI)
    Spacious, uncluttered hero visual with elegant verified badge & typography.
    ==============================================================================
--}}
<div class="relative w-full overflow-hidden" id="onboarding-slider-wrapper">
    <div id="onboarding-slides-container" class="flex transition-transform duration-500 ease-out">
        @foreach($slides as $index => $slide)
            <div class="w-full flex-shrink-0 flex flex-col items-center justify-center text-center space-y-5 px-2" data-slide-index="{{ $index }}">
                
                <!-- 1. Hero Visual (Clean, Unobstructed & Beautiful) -->
                <div class="relative flex items-center justify-center">
                    
                    <!-- Ambient Soft Brand Glow -->
                    <div class="absolute -inset-2 bg-clinic-primary/10 rounded-3xl blur-2xl pointer-events-none"></div>

                    <!-- Clean Square Hero Frame with Blue Background Frame -->
                    <div class="relative w-56 h-56 sm:w-60 sm:h-60 rounded-3xl p-1.5 bg-clinic-primary shadow-2xl shadow-clinic-primary/30 flex items-center justify-center">
                        <div class="w-full h-full rounded-[20px] overflow-hidden bg-clinic-bg">
                            <img src="{{ $slide['image'] }}" alt="{{ $slide['featureName'] }}" class="w-full h-full object-cover rounded-[19px]" />
                        </div>
                    </div>
                </div>

                <!-- 2. Text Content with Accents -->
                <div class="space-y-2 max-w-[310px]">
                    <h2 class="text-lg font-black text-clinic-text leading-snug tracking-tight">
                        {!! $slide['title'] !!}
                    </h2>
                    <p class="text-xs text-clinic-muted font-medium leading-relaxed">
                        {{ $slide['description'] }}
                    </p>
                </div>

            </div>
        @endforeach
    </div>
</div>
