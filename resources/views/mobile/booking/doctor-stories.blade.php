<x-mobile.layout :activeTab="'home'" :hideBottomNav="false">
    <x-slot:title>{{ __('mobile.booking.stories_page_title') }}</x-slot:title>

    <div class="h-full flex flex-col overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header :showBack="true" backUrl="/mobile/home" :title="__('mobile.booking.stories_page_title')" :subtitle="__('mobile.booking.stories_subtitle')" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-start">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-base font-black text-clinic-text">{{ __('mobile.booking.stories_heading') }}</h1>
                        <p class="text-[10px] text-clinic-muted mt-1">{{ __('mobile.booking.stories_desc') }}</p>
                    </div>
                    <span class="material-symbols-outlined text-clinic-primary">video_library</span>
                </div>
                <div class="flex gap-2 overflow-x-auto hide-scrollbar text-[10px] font-bold">
                    <button type="button" class="rounded-xl bg-clinic-primary px-3 py-1.5 text-white">{{ __('mobile.booking.filter_all') }}</button>
                    <button type="button" class="rounded-xl border border-clinic-border bg-clinic-card px-3 py-1.5 text-clinic-muted">{{ __('mobile.booking.filter_medical_tips') }}</button>
                    <button type="button" class="rounded-xl border border-clinic-border bg-clinic-card px-3 py-1.5 text-clinic-muted">{{ __('mobile.booking.filter_emergency_guides') }}</button>
                </div>
            </div>
            @if (empty($data['stories']))
                <div class="rounded-3xl border border-dashed border-clinic-border bg-clinic-card p-8 text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">video_library</span>
                    <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.booking.no_stories_title') }}</h2>
                    <p class="text-xs text-clinic-muted">{{ __('mobile.booking.no_stories_desc') }}</p>
                </div>
            @else
                @foreach ($data['stories'] as $story)
                    <article class="overflow-hidden rounded-3xl border border-clinic-border bg-clinic-card">
                        @if ($story['video_url'] && ($story['media_type'] ?? 'video') === 'image')
                            <img src="{{ $story['video_url'] }}" alt="{{ $story['title'] }}" class="w-full max-h-[420px] object-contain bg-black">
                        @elseif ($story['video_url'])
                            <video controls preload="metadata" class="w-full max-h-[420px] bg-black" aria-label="{{ $story['title'] }}">
                                <source src="{{ $story['video_url'] }}">
                            </video>
                        @else
                            <div class="flex h-40 items-center justify-center bg-clinic-bg-subtle text-clinic-muted">
                                <span class="material-symbols-outlined text-4xl">videocam_off</span>
                            </div>
                        @endif
                        <div class="space-y-2 p-4">
                            <h2 class="text-xs font-black text-clinic-text">{{ $story['title'] }}</h2>
                            @if ($data['clinic_name'])
                                <p class="text-[10px] text-clinic-muted">{{ __('mobile.booking.published_by', ['clinic' => $data['clinic_name']]) }}</p>
                            @endif
                            <div class="flex items-center gap-4 border-t border-clinic-border pt-2 text-[10px] text-clinic-muted font-bold">
                                @if (!empty($story['uploaded_at'])) <span>{{ $story['uploaded_at'] }}</span> @endif
                                <span class="flex items-center gap-1 text-clinic-primary">
                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                    <span>{{ __('mobile.booking.views_count', ['count' => $story['views'] ?? 0]) }}</span>
                                </span>
                                <span class="flex items-center gap-1 text-rose-500">
                                    <span class="material-symbols-outlined text-[14px]">favorite</span>
                                    <span>{{ __('mobile.booking.likes_count', ['count' => $story['likes'] ?? 0]) }}</span>
                                </span>
                                @if (!empty($story['duration'])) <span class="font-mono text-clinic-muted">{{ $story['duration'] }}</span> @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            @endif

            @if ($data['clinic_id'])
                <a href="{{ route('mobile.booking', ['clinic_id' => $data['clinic_id']]) }}" class="block rounded-2xl bg-clinic-primary px-4 py-3 text-center text-xs font-black text-white">{{ __('mobile.booking.view_clinic_slots') }}</a>
            @else
                <a href="/mobile/booking" class="block rounded-2xl bg-clinic-primary px-4 py-3 text-center text-xs font-black text-white">{{ __('mobile.booking.book_consultation_now') }}</a>
            @endif
        </div>
    </div>

    <div id="story-player-modal" class="hidden" aria-hidden="true"></div>
</x-mobile.layout>
