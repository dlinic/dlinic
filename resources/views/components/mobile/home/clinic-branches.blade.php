@props([
    'doctorName' => 'العيادة',
    'branches' => [],
    'branchesUnavailable' => false,
    'branchSchedulesUnavailable' => false,
])

{{--
    ==============================================================================
    🌟 Clinic Branches & Working Hours Component
    Displays clinic physical locations, operational schedule, and booking shortcuts.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">domain</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">فروع ومواعيد عيادة {{ $doctorName }}</h2>
        </div>
        <a href="/mobile/doctor-profile" class="text-clinic-primary text-[11px] font-bold hover:underline">عرض الفروع</a>
    </div>

    @if($branchesUnavailable)
        <div class="bg-clinic-card border border-red-200 dark:border-red-900/50 rounded-2xl p-4 text-center text-xs text-clinic-muted" role="alert" aria-live="polite">
            <p>{{ __('mobile.home.branches_unavailable') }}</p>
            <a href="{{ request()->fullUrl() }}" class="inline-flex mt-2 text-clinic-primary font-bold">{{ __('mobile.common.retry') }}</a>
        </div>
    @else
        @if($branchSchedulesUnavailable && !empty($branches))
            <div class="bg-clinic-card border border-amber-200 dark:border-amber-900/50 rounded-2xl p-3 text-center text-xs text-clinic-muted" role="status">
                {{ __('mobile.home.schedules_unavailable') }}
            </div>
        @endif

        <!-- Branches List -->
        <div class="space-y-2">
            @forelse ($branches as $branch)
            <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">apartment</span>
                    </div>
                    <div class="text-right min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-clinic-text truncate">{{ $branch['name'] }}</span>
                            @if(!empty($branch['is_open']))
                                <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse shrink-0" title="مفتوح الآن"></span>
                            @endif
                        </div>
                        <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">{{ $branch['working_days'] }} • {{ $branch['working_hours'] }}</span>
                    </div>
                </div>
                <a href="/mobile/booking?branch_id={{ $branch['id'] }}" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                    حجز بالفرع
                </a>
            </div>
            @empty
                <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 text-center text-xs text-clinic-muted">
                    لا توجد فروع مسجلة حالياً
                </div>
            @endforelse
        </div>
    @endif
</section>
