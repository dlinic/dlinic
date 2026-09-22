@props([
    'name' => 'preferred_time',
    'selected' => 'today_evening',
])

{{--
    ==============================================================================
    🌟 Home Visit Preferred Timing Selector Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3" id="home-visit-timing-container">
    <div class="flex items-center justify-between">
        <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">calendar_clock</span>
            <span>الموعد المفضل للزيارة</span>
        </h3>
        <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
            تنسيق فوري ⚡
        </span>
    </div>

    <div class="grid grid-cols-2 gap-2 text-xs" id="timing-options">
        <!-- الخيار 1: اليوم مسائياً -->
        <label
            class="timing-card relative flex flex-col p-3 rounded-2xl border border-clinic-primary bg-clinic-primary-light/40 dark:bg-clinic-primary/10 cursor-pointer transition-all active:scale-[0.98]">
            <input type="radio" name="{{ $name }}" value="today_evening" class="sr-only" @checked($selected === 'today_evening') />
            <div class="flex items-center justify-between">
                <span class="text-xs font-black text-clinic-text">اليوم (مسائياً)</span>
                <span class="material-symbols-outlined text-[16px] text-clinic-primary timing-check">check_circle</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-mono font-bold mt-1">06:00 م - 09:00 م</span>
        </label>

        <!-- الخيار 2: غداً صباحاً -->
        <label
            class="timing-card relative flex flex-col p-3 rounded-2xl border border-clinic-border bg-clinic-bg-subtle hover:border-clinic-primary/40 cursor-pointer transition-all active:scale-[0.98]">
            <input type="radio" name="{{ $name }}" value="tomorrow_morning" class="sr-only" @checked($selected === 'tomorrow_morning') />
            <div class="flex items-center justify-between">
                <span class="text-xs font-black text-clinic-text">غداً (صباحاً)</span>
                <span class="material-symbols-outlined text-[16px] text-slate-400 timing-check opacity-0">check_circle</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-mono font-bold mt-1">10:00 ص - 02:00 م</span>
        </label>
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('home-visit-timing-container');
        if (!container) return;

        const cards = container.querySelectorAll('.timing-card');
        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                cards.forEach(function (c) {
                    c.classList.remove('border-clinic-primary', 'bg-clinic-primary-light/40', 'dark:bg-clinic-primary/10');
                    c.classList.add('border-clinic-border', 'bg-clinic-bg-subtle');
                    const icon = c.querySelector('.timing-check');
                    if (icon) {
                        icon.classList.add('opacity-0', 'text-slate-400');
                        icon.classList.remove('opacity-100', 'text-clinic-primary');
                    }
                });

                this.classList.remove('border-clinic-border', 'bg-clinic-bg-subtle');
                this.classList.add('border-clinic-primary', 'bg-clinic-primary-light/40', 'dark:bg-clinic-primary/10');
                const activeIcon = this.querySelector('.timing-check');
                if (activeIcon) {
                    activeIcon.classList.remove('opacity-0', 'text-slate-400');
                    activeIcon.classList.add('opacity-100', 'text-clinic-primary');
                }

                const radio = this.querySelector('input[type="radio"]');
                if (radio) radio.checked = true;
            });
        });
    })();
</script>
