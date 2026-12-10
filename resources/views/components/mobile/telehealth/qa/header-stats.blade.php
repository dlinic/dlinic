@props([
    'totalFaqs' => 0,
    'answeredCount' => 0,
    'chatAvailable' => true,
])

<!-- 🌟 شريط إحصائي علوي متناسق 100% مع نمط صفحات العيادة -->
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-colors text-start">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">quiz</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.telehealth.qa.stats_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ __('mobile.telehealth.qa.stats_count', ['count' => $totalFaqs]) }}</p>
            </div>
        </div>
    </div>

    <!-- أزرار الإجراء السريع: سطر واحد أنيق بدون أي انكسار أو اقتطاع -->
    <div class="grid {{ $chatAvailable ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 pt-1 border-t border-clinic-border/60">
        <button type="button" 
                id="btn-open-ask-modal-cta"
                class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-[10.5px] font-black py-2.5 px-1.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
            <span class="material-symbols-outlined text-[15px] shrink-0">contact_support</span>
            <span>{{ __('mobile.telehealth.qa.ask_short') }}</span>
        </button>

        @if ($chatAvailable)
        <a href="{{ route('mobile.telehealth.chat') }}" 
           class="bg-clinic-primary-soft hover:bg-clinic-primary/20 active:scale-[0.98] text-clinic-primary border border-clinic-primary/30 text-[10.5px] font-black py-2.5 px-1.5 rounded-xl transition-all flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
            <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">forum</span>
            <span>{{ __('mobile.telehealth.qa.live_chat_short') }}</span>
        </a>
        @endif
    </div>
</div>
