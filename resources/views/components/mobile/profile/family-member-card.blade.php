@props([
    'member' => []
])

<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden">
    <div class="flex items-center gap-3.5">
        <div class="w-14 h-14 rounded-2xl overflow-hidden border border-clinic-border shrink-0 bg-clinic-bg">
            <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-full h-full object-cover" />
        </div>

        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-1 mb-0.5">
                <h4 class="text-xs font-black text-clinic-text truncate">{{ $member['name'] }}</h4>
                <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 shrink-0">
                    {{ $member['relationship'] }}
                </span>
            </div>
            <p class="text-[10px] text-clinic-muted font-mono font-medium">ملف طبي: <span class="text-clinic-primary font-bold">{{ $member['file_number'] }}</span></p>
            
            <div class="inline-flex items-center gap-1.5 mt-1 text-[10px] font-bold text-clinic-muted">
                <span class="text-rose-500">🩸 {{ $member['blood_type'] }}</span>
                <span>•</span>
                <span>{{ $member['age'] }}</span>
            </div>
        </div>
    </div>

    <!-- أزرار الإجراءات السريعة للفرد -->
    <div class="pt-2 border-t border-clinic-border/60 grid grid-cols-2 gap-2">
        <a href="{{ route('mobile.booking') }}" class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 rounded-xl transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
            <span>حجز كشف للفرد</span>
        </a>

        <a href="{{ route('mobile.profile.medical-history') }}" class="bg-clinic-bg-subtle hover:bg-clinic-bg text-clinic-text border border-clinic-border text-[11px] font-bold py-2.5 rounded-xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">clinical_notes</span>
            <span>السجل الطبي</span>
        </a>
    </div>
</div>
