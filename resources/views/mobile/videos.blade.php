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

                @foreach ($videos as $video)
                    <article id="video-{{ $video['id'] }}" data-video-card data-category="{{ $video['category_id'] }}"
                             class="bg-clinic-card rounded-3xl border border-clinic-border overflow-hidden {{ $focusVideoId === $video['id'] ? 'ring-2 ring-clinic-primary' : '' }}">
                        <video data-video-id="{{ $video['id'] }}" src="{{ $video['url'] }}#t=0.5" class="w-full max-h-[70vh] bg-black object-contain"
                               controls playsinline preload="metadata"></video>
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $video['title'] }}</h2>
                                <button type="button" data-video-like="{{ $video['id'] }}" aria-pressed="{{ $video['is_liked'] ? 'true' : 'false' }}"
                                        class="shrink-0 flex items-center gap-1 text-xs font-bold text-clinic-muted" aria-label="{{ __('mobile.media.like') }}">
                                    <span data-like-icon class="material-symbols-outlined text-[24px] {{ $video['is_liked'] ? 'text-rose-500' : '' }}"
                                          style="font-variation-settings: 'FILL' {{ $video['is_liked'] ? 1 : 0 }}">favorite</span>
                                    <span data-like-count>{{ $video['likes'] }}</span>
                                </button>
                            </div>
                            @if ($video['description'])
                                <p class="text-xs text-clinic-muted leading-relaxed">{{ $video['description'] }}</p>
                            @endif
                            <div class="flex items-center gap-2 text-[11px] text-clinic-muted font-bold">
                                @if ($video['category'])
                                    <span class="px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary">{{ $video['category'] }}</span>
                                @endif
                                <span>{{ $video['duration_label'] }}</span>
                                <span>·</span>
                                <span>{{ $video['posted'] }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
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
