@props(['videos' => [], 'clinicId' => null])
{{-- The clinic's latest videos on the patient home. Plays in place; "see all" opens the videos page. --}}
@if (! empty($videos))
    <section id="home-videos" class="space-y-2">
        <x-mobile.section-title :title="__('mobile.media.videos_title')" icon="smart_display"
            :actionText="__('mobile.media.see_all')" :actionHref="route('mobile.videos', ['clinic_id' => $clinicId])" />
        <div class="flex gap-3 overflow-x-auto snap-x snap-mandatory hide-scrollbar pb-1">
            @foreach ($videos as $video)
                <article class="snap-start shrink-0 w-44 bg-clinic-card rounded-2xl border border-clinic-border overflow-hidden">
                    <video data-video-id="{{ $video['id'] }}" src="{{ $video['url'] }}#t=0.5" class="w-full aspect-[9/14] object-cover bg-black"
                           controls playsinline preload="metadata"></video>
                    <div class="p-2.5 space-y-1.5">
                        <h3 class="text-[11px] font-black text-clinic-text line-clamp-2 leading-snug min-h-[2.4em]">{{ $video['title'] }}</h3>
                        <div class="flex items-center justify-between text-[10px] text-clinic-muted font-bold">
                            <span>{{ $video['duration_label'] }}</span>
                            <button type="button" data-video-like="{{ $video['id'] }}" aria-pressed="{{ $video['is_liked'] ? 'true' : 'false' }}"
                                    class="flex items-center gap-0.5" aria-label="{{ __('mobile.media.like') }}">
                                <span data-like-icon class="material-symbols-outlined text-[18px] {{ $video['is_liked'] ? 'text-rose-500' : '' }}"
                                      style="font-variation-settings: 'FILL' {{ $video['is_liked'] ? 1 : 0 }}">favorite</span>
                                <span data-like-count>{{ $video['likes'] }}</span>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
