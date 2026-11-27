@props([
    'title' => null,
    'channels' => [
        'facebook' => '#',
        'twitter' => '#',
        'instagram' => '#',
        'tiktok' => '#',
        'youtube' => '#',
        'linkedin' => '#',
        'website' => 'https://www.dr-ahmed.com',
    ]
])
@php
    $title = $title ?? __('mobile.doctor_components.social_title');
@endphp

<section class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3 text-start">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[16px]">share</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.doctor_components.social_heading') }}</h3>
        </div>
        <span class="text-[9px] font-bold text-clinic-muted">{{ __('mobile.doctor_components.direct_contact') }}</span>
    </div>

    <div class="flex flex-col items-center gap-2.5 pt-1">
        <!-- شبكة الأيقونات الاجتماعية الفاخرة بالألوان الرسمية -->
        <div class="flex items-center justify-center gap-2 flex-wrap">
            <!-- LinkedIn -->
            @if (!empty($channels['linkedin']))
                <a href="{{ $channels['linkedin'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background-color: #0A66C2;" title="LinkedIn">
                    <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                    </svg>
                </a>
            @endif

            <!-- YouTube -->
            @if (!empty($channels['youtube']))
                <a href="{{ $channels['youtube'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background-color: #FF0000;" title="YouTube">
                    <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M10 15l5.19-3L10 9v6m11.56-7.83c.13.47.22 1.1.28 1.9.07.8.1 1.49.1 2.09L22 12c0 2.19-.16 3.8-.44 4.83-.25.9-.83 1.48-1.73 1.73-.47.13-1.33.22-2.65.28-1.3.07-2.49.1-3.59.1L12 19c-4.19 0-6.8-.16-7.83-.44-.9-.25-1.48-.83-1.73-1.73-.13-.47-.22-1.1-.28-1.9-.07-.8-.1-1.49-.1-2.09L22 12c0-2.19.16-3.8.44-4.83.25-.9.83-1.48 1.73-1.73.47-.13 1.33-.22 2.65-.28 1.3-.07 2.49-.1 3.59-.1L12 5c4.19 0 6.8.16 7.83.44.9.25 1.48.83 1.73 1.73z"/>
                    </svg>
                </a>
            @endif

            <!-- TikTok -->
            @if (!empty($channels['tiktok']))
                <a href="{{ $channels['tiktok'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background-color: #000000;" title="TikTok">
                    <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M12.53 2c.08 1.48.74 2.87 1.83 3.84A6.16 6.16 0 0 0 18.2 7.1v2.9a8.94 8.94 0 0 1-3.67-.84v6.86a6.02 6.02 0 1 1-6.02-6.02c.4 0 .78.04 1.15.12v3.08a3.02 3.02 0 1 0 1.87 2.82V2h3z"/>
                    </svg>
                </a>
            @endif

            <!-- Instagram -->
            @if (!empty($channels['instagram']))
                <a href="{{ $channels['instagram'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background: linear-gradient(45deg, #F58529, #DD2A7B, #8134AF);" title="Instagram">
                    <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                    </svg>
                </a>
            @endif

            <!-- X (Twitter) -->
            @if (!empty($channels['twitter']))
                <a href="{{ $channels['twitter'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background-color: #000000;" title="X">
                    <svg width="12" height="12" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                    </svg>
                </a>
            @endif

            <!-- Facebook -->
            @if (!empty($channels['facebook']))
                <a href="{{ $channels['facebook'] }}" target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95"
                   style="background-color: #1877F2;" title="Facebook">
                    <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24">
                        <path
                            d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </a>
            @endif
        </div>

        <!-- زر الموقع الإلكتروني الرسمي -->
        @if (!empty($channels['website']))
            <a href="{{ $channels['website'] }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all text-[11px] font-bold border border-clinic-primary/20 shadow-2xs active:scale-95">
                <span class="material-symbols-outlined text-[16px]">language</span>
                <span>{{ __('mobile.doctor_components.visit_website') }}</span>
            </a>
        @endif
    </div>
</section>
