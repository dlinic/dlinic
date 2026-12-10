@props([
    'slides' => null,
])

{{--
    ==============================================================================
    🌟 Onboarding Interactive Hero Slider Component (Clean & Premium Medical UI)
    Neutral local icon-based fallback with zero remote images (no Unsplash)
    and zero hardcoded doctor/branch data.
    Supports dynamic feeds from clinic-app/config or custom payload.
    Supports 0, 1, or N slides smoothly.
    ==============================================================================
--}}
@php
    if ($slides === null) {
        // Contract fallback: Neutral, platform-level medical feature highlights
        $slides = [
            [
                'id' => 1,
                'featureName' => (\App\Services\AppContentService::text('onboarding_slide1_title') ?? __('mobile.onboarding.slides.1.title')),
                'title' => (\App\Services\AppContentService::text('onboarding_slide1_title') ?? __('mobile.onboarding.slides.1.title')),
                'description' => (\App\Services\AppContentService::text('onboarding_slide1_description') ?? __('mobile.onboarding.slides.1.description')),
                'icon' => 'calendar_month',
                'image' => asset('images/onboarding/slide1.jpg'),
            ],
            [
                'id' => 2,
                'featureName' => (\App\Services\AppContentService::text('onboarding_slide2_title') ?? __('mobile.onboarding.slides.2.title')),
                'title' => (\App\Services\AppContentService::text('onboarding_slide2_title') ?? __('mobile.onboarding.slides.2.title')),
                'description' => (\App\Services\AppContentService::text('onboarding_slide2_description') ?? __('mobile.onboarding.slides.2.description')),
                'icon' => 'chat_bubble',
                'image' => asset('images/onboarding/slide2.jpg'),
            ],
            [
                'id' => 3,
                'featureName' => (\App\Services\AppContentService::text('onboarding_slide3_title') ?? __('mobile.onboarding.slides.3.title')),
                'title' => (\App\Services\AppContentService::text('onboarding_slide3_title') ?? __('mobile.onboarding.slides.3.title')),
                'description' => (\App\Services\AppContentService::text('onboarding_slide3_description') ?? __('mobile.onboarding.slides.3.description')),
                'icon' => 'clinical_notes',
                'image' => asset('images/onboarding/slide3.jpg'),
            ],
        ];
    }
    $totalSlides = is_countable($slides) ? count($slides) : 0;
@endphp

<div class="relative w-full overflow-hidden" id="onboarding-slider-wrapper" dir="ltr">
    <div id="onboarding-slides-container" dir="ltr" class="flex transition-transform duration-500 ease-out" data-initial-total="{{ $totalSlides }}">
        @if($totalSlides === 0)
            <div class="w-full flex flex-col items-center justify-center text-center p-8 text-clinic-muted text-xs font-medium" id="onboarding-no-slides">
                <div class="w-16 h-16 rounded-2xl bg-clinic-card text-clinic-primary flex items-center justify-center shadow-md border border-clinic-primary/20 mb-3">
                    <span class="material-symbols-outlined text-[32px]">local_hospital</span>
                </div>
                <span>{{ __('mobile.onboarding.welcome_platform') }}</span>
            </div>
        @else
            @foreach($slides as $index => $slide)
                <div class="w-full flex-shrink-0 flex flex-col items-center justify-center text-center space-y-5 px-2" data-slide-index="{{ $index }}">
                    
                    <!-- 1. Hero Visual (Clean Local Icon-based or Dynamic Local Asset Frame) -->
                    <div class="relative flex items-center justify-center">
                        <!-- Ambient Soft Brand Glow -->
                        <div class="absolute -inset-3 bg-clinic-primary/15 rounded-[36px] blur-2xl pointer-events-none"></div>

                        <!-- Clean Square Hero Frame with Soft Gradient Frame -->
                        <div class="relative w-56 h-56 sm:w-64 sm:h-64 rounded-[32px] p-2 bg-gradient-to-b from-clinic-primary/20 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/25 shadow-xl shadow-clinic-primary/15 flex items-center justify-center">
                            @if(!empty($slide['image']))
                                <div class="relative w-full h-full rounded-[24px] overflow-hidden bg-clinic-bg shadow-inner">
                                    <img src="{{ $slide['image'] }}" alt="{{ $slide['featureName'] ?? __('mobile.onboarding.slide_alt') }}" class="w-full h-full object-cover rounded-[24px]" />
                                </div>
                            @else
                                <div class="w-full h-full rounded-[24px] bg-gradient-to-b from-clinic-primary/10 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/20 flex flex-col items-center justify-center p-6 text-center space-y-3 shadow-inner">
                                    <div class="w-16 h-16 rounded-2xl bg-clinic-card text-clinic-primary flex items-center justify-center shadow-md shadow-clinic-primary/10 border border-clinic-primary/20">
                                        <span class="material-symbols-outlined text-[36px]">{{ $slide['icon'] ?? 'health_and_safety' }}</span>
                                    </div>
                                    @if(!empty($slide['featureName']))
                                        <span class="text-xs font-bold text-clinic-primary px-3 py-1 rounded-full bg-clinic-primary-soft">
                                            {{ $slide['featureName'] }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 2. Text Content with Accents -->
                    <div class="space-y-2 max-w-[330px] px-1">
                        <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug tracking-tight">
                            {{ $slide['title'] }}
                        </h2>
                        <p class="text-xs text-clinic-muted font-medium leading-relaxed">
                            {{ $slide['description'] }}
                        </p>
                    </div>

                </div>
            @endforeach
        @endif
    </div>
</div>
