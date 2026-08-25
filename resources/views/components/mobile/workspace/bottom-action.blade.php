@props([
    'targetUrl' => '/mobile/home',
    'btnText' => 'دخول إلى عيادة الطبيب المحدد',
    'caption' => 'يمكنك التبديل بين الأطباء في أي وقت من القائمة الجانبية',
])

{{--
    ==============================================================================
    🌟 Workspace Bottom Action Bar Component
    Sticky bottom CTA to enter selected doctor workspace.
    ==============================================================================
--}}
<div class="fixed bottom-0 inset-x-0 max-w-md mx-auto bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-4 z-40 shadow-lg flex flex-col gap-2 select-none">
    <button id="submit-workspace-btn"
            type="button"
            data-target-url="{{ $targetUrl }}"
            class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span>{{ $btnText }}</span>
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
    </button>
    <p class="text-[10px] text-clinic-muted text-center font-bold">
        {{ $caption }}
    </p>
</div>
