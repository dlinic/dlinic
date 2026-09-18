@props([
    'placeholder' => 'ابحث عن كشف، موعد، أو روشتة طبية...',
])

<div class="relative w-full">
    <div class="relative flex items-center bg-dlinic-card dark:bg-[#12233F] border border-dlinic-border rounded-2xl shadow-2xs hover:border-[#0875D1]/50 focus-within:border-[#0875D1] focus-within:ring-2 focus-within:ring-[#0875D1]/15 transition-all">
        <!-- Search Icon -->
        <span class="material-symbols-outlined text-[20px] text-dlinic-muted pr-3.5 pl-1 shrink-0 pointer-events-none">
            search
        </span>

        <!-- Input Field -->
        <input type="text"
               placeholder="{{ $placeholder }}"
               class="w-full py-3.5 pr-2 pl-4 bg-transparent text-xs sm:text-sm text-dlinic-text placeholder:text-dlinic-muted focus:outline-hidden border-none text-right font-medium" />
    </div>
</div>
