<a href="{{ route('mobile.profile.family-members') }}"
   class="w-full bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-start">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
            <span class="material-symbols-outlined text-[18px]">family_restroom</span>
        </div>
        <div class="min-w-0">
            <span class="text-xs font-black text-clinic-text block truncate">{{ __('أفراد العائلة') }}</span>
            <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('احجز لأهلك وتابع ملفاتهم من حسابك') }}</span>
        </div>
    </div>
    <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180">chevron_left</span>
</a>
