@props([
    'history' => []
])

<!-- 🌟 سجل قياسات ضغط الدم المسجلة -->
<div class="space-y-3 text-start select-none" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- رأس السجل وفلاتر التصفية -->
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-clinic-primary"></span>
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_history_title') }}</h4>
        </div>

        <!-- فلاتر تصفية السجل -->
        <div class="flex items-center gap-1 text-[9px] font-bold">
            <button type="button" class="bp-filter-btn px-2.5 py-1 rounded-xl bg-clinic-primary text-white shadow-2xs cursor-pointer" data-filter="all">{{ __('mobile.profile.components.filter_all') }}</button>
            <button type="button" class="bp-filter-btn px-2.5 py-1 rounded-xl bg-clinic-card text-clinic-muted border border-clinic-border cursor-pointer" data-filter="normal">{{ __('mobile.profile.components.bp_filter_normal') }}</button>
            <button type="button" class="bp-filter-btn px-2.5 py-1 rounded-xl bg-clinic-card text-clinic-muted border border-clinic-border cursor-pointer" data-filter="elevated">{{ __('mobile.profile.components.bp_filter_elevated') }}</button>
        </div>
    </div>

    <!-- بطاقة قائمة القياسات -->
    <div class="bg-clinic-card rounded-3xl border border-clinic-border shadow-xs divide-y divide-clinic-border/60 overflow-hidden" id="bp-history-list">
        @forelse ($history as $item)
            @php
                $filterCategory = $item['category'] ?? 'recorded';
                $badgeClass = $filterCategory === 'elevated'
                    ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20'
                    : ($filterCategory === 'normal'
                        ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20'
                        : 'bg-clinic-bg-subtle text-clinic-muted border-clinic-border');
            @endphp

            <div class="bp-history-item p-4 flex items-center justify-between gap-3 hover:bg-clinic-bg-subtle/50 transition-colors"
                 data-category="{{ $filterCategory }}">
                
                <!-- الجانب الأيمن: القراءة والملاحظة والنبض -->
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-black text-sm text-clinic-text tracking-tight" dir="ltr">{{ $item['bp'] }}</span>
                        <span class="text-[9px] font-mono text-clinic-muted">mmHg</span>
                        
                        <!-- النبض -->
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono text-[9px] border border-clinic-border">
                            <span class="material-symbols-outlined text-[10px] text-rose-500">favorite</span>
                            <span>{{ $item['hr'] }}</span>
                        </span>
                    </div>

                    <!-- سياق القياس أو الملاحظة -->
                    <p class="text-[10px] text-clinic-muted font-medium truncate">{{ $item['note'] }}</p>
                </div>

                <!-- الجانب الأيسر: شارة الحالة وتاريخ القياس -->
                <div class="text-end shrink-0 space-y-1">
                    <span class="inline-block text-[9px] font-black px-2.5 py-0.5 rounded-lg {{ $badgeClass }} border">
                        {{ $item['status'] }}
                    </span>
                    <span class="text-[9px] text-clinic-muted font-bold block">{{ $item['date'] }}</span>
                </div>

            </div>
        @empty
            <div class="p-8 text-center text-clinic-muted text-xs font-bold">
                {{ __('mobile.profile.components.bp_no_history') }}
            </div>
        @endforelse
    </div>

</div>
