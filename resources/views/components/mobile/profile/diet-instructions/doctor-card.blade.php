@props(['doctor'])

<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 flex-1 min-w-0">
            <div class="relative w-12 h-12 rounded-2xl overflow-hidden border border-clinic-primary/30 shrink-0 shadow-2xs">
                <img src="{{ $doctor['avatar'] }}" alt="{{ $doctor['name'] }}" class="w-full h-full object-cover"/>
                <span class="absolute bottom-0.5 right-0.5 w-3 h-3 bg-emerald-500 border-2 border-white dark:border-slate-900 rounded-full"></span>
            </div>
            <div class="space-y-0.5 flex-1 min-w-0">
                <div class="flex items-center gap-1.5">
                    <h3 class="text-xs font-black text-clinic-text">{{ $doctor['name'] }}</h3>
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0" title="طبيب معتمد">verified</span>
                </div>
                <p class="text-[10px] text-clinic-muted font-medium leading-tight">{{ $doctor['specialty'] }}</p>
                <div class="flex items-center gap-2 pt-0.5 flex-wrap">
                    <span
                        class="inline-flex items-center gap-1 text-[9px] font-black text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-full border border-clinic-primary/20 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
                        خطة رعاية معتمدة
                    </span>
                        @if (!empty($doctor['last_updated']))
                            <span class="text-[9px] text-clinic-muted font-medium shrink-0">محدثة: {{ $doctor['last_updated'] }}</span>
                        @endif
                </div>
            </div>
        </div>

        <button type="button"
                onclick="window.openAskDoctorModal && window.openAskDoctorModal()"
                class="px-3 py-2 rounded-2xl bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 text-xs font-black transition-all flex items-center gap-1.5 active:scale-95 shadow-2xs shrink-0 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">chat</span>
            <span>استشارة</span>
        </button>
    </div>
</div>
