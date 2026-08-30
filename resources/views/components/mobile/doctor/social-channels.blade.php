@props([
    'title' => 'قنوات التواصل والاستشارات',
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

<section class="space-y-2.5 text-right">
    <x-mobile.section-title 
        :title="$title" 
        icon="share" 
    />

    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm flex flex-col items-center gap-3">
        <!-- شبكة قنوات التواصل الاجتماعي -->
        <div class="flex flex-wrap justify-center items-center gap-3">
            <!-- Facebook -->
            @if (!empty($channels['facebook']))
                <a href="{{ $channels['facebook'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-[#1877F2]/10 hover:bg-[#1877F2] text-[#1877F2] hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-[#1877F2]/15" aria-label="Facebook">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
            @endif

            <!-- X (Twitter) -->
            @if (!empty($channels['twitter']))
                <a href="{{ $channels['twitter'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-zinc-500/10 hover:bg-zinc-900 dark:hover:bg-zinc-100 text-zinc-900 dark:text-zinc-100 hover:text-white dark:hover:text-zinc-900 flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-zinc-500/15" aria-label="X">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
            @endif

            <!-- Instagram -->
            @if (!empty($channels['instagram']))
                <a href="{{ $channels['instagram'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-[#E4405F]/10 hover:bg-[#E4405F] text-[#E4405F] hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-[#E4405F]/15" aria-label="Instagram">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                </a>
            @endif

            <!-- TikTok -->
            @if (!empty($channels['tiktok']))
                <a href="{{ $channels['tiktok'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-zinc-500/10 hover:bg-black dark:hover:bg-white text-zinc-900 dark:text-zinc-100 hover:text-white dark:hover:text-black flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-zinc-500/15" aria-label="TikTok">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.03 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.9-.32-1.98-.23-2.81.31-.75.42-1.24 1.25-1.33 2.1-.1.7.1 1.41.53 1.98.5.73 1.36 1.19 2.26 1.17.83.06 1.65-.31 2.21-.91.54-.59.77-1.36.76-2.14V.02z"/></svg>
                </a>
            @endif

            <!-- YouTube -->
            @if (!empty($channels['youtube']))
                <a href="{{ $channels['youtube'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-[#FF0000]/10 hover:bg-[#FF0000] text-[#FF0000] hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-[#FF0000]/15" aria-label="YouTube">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                </a>
            @endif

            <!-- LinkedIn -->
            @if (!empty($channels['linkedin']))
                <a href="{{ $channels['linkedin'] }}" target="_blank" rel="noopener noreferrer" class="w-11 h-11 rounded-2xl bg-[#0A66C2]/10 hover:bg-[#0A66C2] text-[#0A66C2] hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shadow-2xs border border-[#0A66C2]/15" aria-label="LinkedIn">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                </a>
            @endif
        </div>

        <!-- زر الموقع الإلكتروني الرسمي -->
        @if (!empty($channels['website']))
            <a href="{{ $channels['website'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all text-[11px] font-bold border border-clinic-primary/20 shadow-2xs active:scale-95">
                <span class="material-symbols-outlined text-[16px]">language</span>
                <span>زيارة الموقع الإلكتروني للعيادة</span>
            </a>
        @endif
    </div>
</section>
