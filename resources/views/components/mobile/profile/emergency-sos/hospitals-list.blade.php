@props([
    'hospitals' => []
])

{{--
    ==============================================================================
    🏥 Nearest Emergency Hospitals & Catheterization Centers List Component
    ==============================================================================
--}}
<div class="space-y-2.5 text-right select-none">
    <div class="flex items-center justify-between px-1">
        <h5 class="text-xs font-black text-clinic-text">أقرب مراكز طوارئ مجهزة للقسطرة</h5>
        <span
            class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-2 py-0.5 rounded-lg flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>متاحة 24 ساعة</span>
        </span>
    </div>

    <div class="space-y-2">
        @foreach ($hospitals as $hospital)
            <div
                class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between hover:border-clinic-primary/40 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <div
                        class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                        <span class="material-symbols-outlined text-[20px]">local_hospital</span>
                    </div>
                    <div class="min-w-0">
                        <h6 class="text-xs font-black text-clinic-text leading-tight truncate">{{ $hospital['name'] }}</h6>
                        <div class="flex items-center gap-2 mt-1">
                            <span
                                class="inline-flex items-center gap-1 text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg border border-clinic-primary/20 shrink-0"
                                dir="rtl">
                                <span class="material-symbols-outlined text-[13px]">location_on</span>
                                <span>{{ $hospital['distance'] }}</span>
                            </span>
                            <span class="text-[10px] text-clinic-muted font-medium truncate">مجهز لقسطرة القلب</span>
                        </div>
                    </div>
                </div>

                <a href="tel:{{ $hospital['phone'] }}"
                   title="اتصال بالطوارئ"
                   class="w-10 h-10 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white flex items-center justify-center shadow-xs shadow-clinic-primary/20 transition-all active:scale-95 cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[19px]">call</span>
                </a>
            </div>
        @endforeach
    </div>
</div>
