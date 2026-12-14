{{-- One video card on the patient's videos page (also sent by "عرض المزيد"). --}}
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
