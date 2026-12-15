@props(['stories' => [], 'doctorName' => '', 'avatar' => null])
{{-- The doctor's stories on the patient home: one circle per story, like WhatsApp.
     Tapping opens the full-screen viewer (story-viewer below). Patients can only like. --}}
@if (! empty($stories))
    <section id="home-stories" class="space-y-2">
        <x-mobile.section-title :title="__('mobile.media.stories_title')" icon="amp_stories" />
        <div class="flex gap-3 overflow-x-auto hide-scrollbar pb-1 px-1">
            @foreach ($stories as $i => $story)
                <button type="button" data-story-open="{{ $i }}" class="shrink-0 w-16 flex flex-col items-center gap-1 active:scale-95 transition-transform"
                        aria-label="{{ $story['title'] ?: __('mobile.media.story') }}">
                    <span data-story-ring="{{ $story['id'] }}"
                          class="story-ring {{ $story['is_viewed'] ? 'is-viewed' : '' }} w-16 h-16 rounded-full p-[3px] flex items-center justify-center">
                        <span class="w-full h-full rounded-full overflow-hidden bg-clinic-bg-subtle border-2 border-clinic-card flex items-center justify-center">
                            @if ($story['media_type'] === 'image')
                                <img src="{{ $story['url'] }}" alt="" class="w-full h-full object-cover" loading="lazy">
                            @else
                                <video src="{{ $story['url'] }}#t=0.5" class="w-full h-full object-cover" muted playsinline preload="metadata"></video>
                            @endif
                        </span>
                    </span>
                    <span class="text-[10px] font-bold text-clinic-muted truncate w-full text-center">{{ $story['posted'] }}</span>
                </button>
            @endforeach
        </div>
    </section>

    <div id="story-viewer" class="hidden fixed inset-0 z-[90] bg-black text-white flex flex-col" aria-hidden="true" role="dialog" aria-modal="true">
        <div class="absolute top-0 inset-x-0 z-20 p-3 pt-[max(0.75rem,env(safe-area-inset-top))] space-y-3 bg-gradient-to-b from-black/70 to-transparent">
            <div data-story-bars class="flex gap-1"></div>
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full overflow-hidden bg-white/20 shrink-0 flex items-center justify-center">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="" class="w-full h-full object-cover">
                    @else
                        <span class="material-symbols-outlined text-[20px]">stethoscope</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-black truncate">{{ $doctorName }}</p>
                    <p data-story-posted class="text-[11px] text-white/70"></p>
                </div>
                <button type="button" data-story-close class="w-10 h-10 rounded-full bg-white/15 flex items-center justify-center" aria-label="{{ __('mobile.common.close') }}">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>

        <div class="relative flex-1 flex items-center justify-center overflow-hidden">
            <img data-story-image class="hidden max-w-full max-h-full object-contain" alt="">
            <video data-story-video class="hidden w-full h-full object-contain" playsinline></video>
            {{-- Tap the start side to go back, the end side to go on (start = right in Arabic). --}}
            <button type="button" data-story-zone="start" class="absolute inset-y-0 start-0 w-1/3 z-10" aria-label="{{ __('mobile.media.previous') }}"></button>
            <button type="button" data-story-zone="end" class="absolute inset-y-0 end-0 w-2/3 z-10" aria-label="{{ __('mobile.media.next') }}"></button>
        </div>

        <div class="absolute bottom-0 inset-x-0 z-20 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] flex items-end justify-between gap-3 bg-gradient-to-t from-black/70 to-transparent">
            <p data-story-title class="text-sm font-bold leading-relaxed flex-1"></p>
            <button type="button" data-story-like aria-pressed="false" class="shrink-0 flex flex-col items-center gap-0.5" aria-label="{{ __('mobile.media.like') }}">
                <span data-like-icon class="material-symbols-outlined text-[32px]">favorite</span>
                <span data-like-count class="text-[11px] font-bold">0</span>
            </button>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}" type="application/json" id="clinic-stories-data">@json($stories)</script>
    <style>
        .story-ring { background: conic-gradient(var(--clinic-primary, #10b981), #f59e0b, var(--clinic-primary, #10b981)); }
        .story-ring.is-viewed { background: rgb(148 163 184 / .45); }
    </style>
@endif
