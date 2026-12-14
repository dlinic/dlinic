<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.media.videos_title') }}</x-slot:title>

    <div class="h-full flex flex-col select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.home', ['clinic_id' => $clinic?->id])"
                :title="__('mobile.media.videos_title')"
                :subtitle="$clinic?->localized('doctor_name') ?: $clinic?->localized('name')"
                :showMenu="false"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 pb-24 space-y-4" id="videos-page">
            @if (! $videosEnabled || empty($videos))
                <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-2" id="videos-empty">
                    <span class="material-symbols-outlined text-[40px] text-clinic-muted">smart_display</span>
                    <p class="text-sm font-black text-clinic-text">{{ __('mobile.media.no_videos_title') }}</p>
                    <p class="text-xs text-clinic-muted">{{ __('mobile.media.no_videos_text') }}</p>
                </div>
            @else
                @if (count($categories) > 1)
                    <div class="flex gap-2 overflow-x-auto hide-scrollbar" id="video-category-filter">
                        <button type="button" data-video-filter="" aria-pressed="true"
                                class="video-filter shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-border">{{ __('mobile.media.all') }}</button>
                        @foreach ($categories as $category)
                            <button type="button" data-video-filter="{{ $category['id'] }}" aria-pressed="false"
                                    class="video-filter shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-border">{{ $category['name'] }}</button>
                        @endforeach
                    </div>
                @endif

                <div id="video-list" class="space-y-4">
                    @foreach ($videos as $video)
                        @include('mobile.partials.video-card', ['video' => $video, 'focusVideoId' => $focusVideoId])
                    @endforeach
                </div>

                <button type="button" id="videos-more" data-next-page="2" data-error="{{ __('حدث خطأ، حاول مرة أخرى.') }}"
                        data-url="{{ route('mobile.videos.more', ['clinic_id' => $clinic?->id]) }}"
                        class="{{ $hasMore ? '' : 'hidden' }} w-full py-3 rounded-2xl border border-clinic-border bg-clinic-card text-sm font-black text-clinic-primary flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[20px]" data-more-icon>expand_more</span>
                    <span data-more-label>{{ __('عرض المزيد') }}</span>
                </button>
            @endif
        </div>
    </div>

    <style>
        .video-filter { background: var(--clinic-card); color: var(--clinic-text); }
        .video-filter[aria-pressed="true"] { background: var(--clinic-primary); color: #fff; border-color: var(--clinic-primary); }
    </style>

    @push('scripts')
    @vite(['resources/js/mobile/pages/videosPage.js'])
    @endpush
</x-mobile.layout>
