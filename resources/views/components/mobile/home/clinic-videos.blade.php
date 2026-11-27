@props([
    'videos' => null,
])

@php
    $videos = $videos ?? [
        [
            'title' => __('mobile.home.video_tour'),
            'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC-gW4zXXo52fSfy6r1sSwUOoiNHUmzdhVDQpeDfCTMbMwQZhlE6PWQOCXzDWBb8jfVQ3yiquZzlqO8KnrSPK9mpoNSXzBcbg8baf7ktJJnUOclEGWCx9OoYPVgrm6TCLLyklyaEAnT0z0e2nNYdNIZNaZaKw4FO4MENkuaDQvzPnZjpW3-n3gktMM13TYGPsM4soa2iCXpL_HKvgAvZ0UShUKiCWulaoXBZIV9bo8D_2erQXxtlLkX-A',
        ],
        [
            'title' => __('mobile.home.video_equipment'),
            'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC2IkBky_i_Y3R6BCW7BUQxqxDyCOLCEwaroK8nYLRfVzKlMzvYAUf8d_KjuSxjJVVODpwXn2xuPXfoEJnqfKHdXdwS07VSswBDLqThhipOnEXJy5CrpRzJcv31pXrBkpBv4tz2-pSmzmI8R0cX3ox5ET8tmQRDFLSg-mKR4F1OnMfwbgZbf-ocYvICWHZWh8R_R24cUBqK4bPbQsGdXMLYS9HBC1scAz4XZoklKcqgEl1e25infdxc2A',
        ],
        [
            'title' => __('mobile.home.video_heart_tips'),
            'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDnX8ovadb-A-KSAN1vlSRyvf2guZB2eMsm38zKWX0VpoFKhIjj737wMAqxRa6RAvX7y0JBxUhorKONCBa_iAv7V6BP4p0BwAQoyrkkCRD1tqoiVVNU6DuBI7yGZYbrTcuXnFRUdGf7rg_5HjWJv_8yKSOlRxueeUHK-fz7JAESNPhky2Gsb51xqpu9I2KUeOrFoE7SzTIviA2rmD27pNSq_xIuwUFhKh38DvLr0L0ul2G92Yi48hU5Qw',
        ],
    ];
@endphp

{{--
    ==============================================================================
    Clinic Video Reels Component
    Horizontal carousel showcasing doctor reels and clinic video stories.
    ==============================================================================
--}}
<section class="space-y-3">
    <x-mobile.section-title :title="__('mobile.home.videos_section_title')" icon="smart_display" />

    <div class="flex overflow-x-auto hide-scrollbar gap-3 pb-2 -mx-4 px-4 scroll-smooth">
        @foreach($videos as $video)
            <div class="min-w-[135px] w-[135px] h-[190px] rounded-2xl overflow-hidden relative shadow-xs hover:shadow-md cursor-pointer group shrink-0 border border-clinic-border transition-all">
                <img alt="{{ $video['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="{{ $video['image'] }}"/>
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">play_arrow</span>
                    </div>
                </div>
                <div class="absolute bottom-2.5 left-2.5 right-2.5 text-white">
                    <p class="text-[11px] font-bold truncate">{{ $video['title'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
