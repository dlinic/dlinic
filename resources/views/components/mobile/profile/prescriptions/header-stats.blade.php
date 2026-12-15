@props([
    'totalCount' => 0,
])

<!-- 🌟 شريط إحصائي علوي مع زر رفع روشتة جديدة -->
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-colors text-start" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">prescriptions</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.rx_stats_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">
                    {{ __('mobile.profile.components.rx_stats_total_prefix') }} <span class="font-bold text-clinic-primary font-mono">{{ $totalCount }}</span> {{ __('mobile.profile.components.rx_stats_total_suffix') }}
                </p>
            </div>
        </div>
    </div>

    <!-- زر إضافة / رفع روشتة جديدة -->
    <div class="pt-1 border-t border-clinic-border/60">
        <button type="button" 
                data-on-click="window.openPrescriptionUploadModal && window.openPrescriptionUploadModal()" 
                class="w-full bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
            <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
            <span>{{ __('mobile.profile.upload_new_rx') }}</span>
        </button>
    </div>
</div>
