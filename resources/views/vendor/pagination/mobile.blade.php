{{-- Page numbers in the mobile app's style (the site default is Bootstrap, for the admin panel). --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3 pt-1">
        @if ($paginator->onFirstPage())
            <span class="w-10 h-10 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted/40 flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px] rtl:rotate-180">chevron_left</span>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"
               class="w-10 h-10 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-primary flex items-center justify-center active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-[20px] rtl:rotate-180">chevron_left</span>
            </a>
        @endif

        <span class="text-xs font-bold text-clinic-muted">
            {{ __('صفحة :current من :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"
               class="w-10 h-10 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-primary flex items-center justify-center active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-[20px] rtl:rotate-180">chevron_right</span>
            </a>
        @else
            <span class="w-10 h-10 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted/40 flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px] rtl:rotate-180">chevron_right</span>
            </span>
        @endif
    </nav>
@endif
