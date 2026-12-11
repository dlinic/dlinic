@props([
    'doctorName' => null,
    'branches' => [],
    'branchesUnavailable' => false,
    'branchSchedulesUnavailable' => false,
])

@php
    $doctorName = $doctorName ?: __('mobile.common.clinic_label');
@endphp

<section class="space-y-2.5">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">domain</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('mobile.home.clinic_branches_title', ['doctor' => $doctorName]) }}</h2>
        </div>
        <a href="/mobile/doctor-profile" class="text-clinic-primary text-[11px] font-bold hover:underline">{{ __('mobile.home.view_branches') }}</a>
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

        <div class="space-y-2">
            @forelse ($branches as $branch)
            <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">apartment</span>
                    </div>
                    <div class="text-start min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-clinic-text truncate">{{ $branch['name'] }}</span>
                            @if(!empty($branch['is_open']))
                                <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse shrink-0" title="{{ __('mobile.home.open_now') }}"></span>
                            @endif
                        </div>
                        @if (! empty($branch['schedule_groups']))
                            @foreach ($branch['schedule_groups'] as $group)
                                <span class="text-[10px] text-clinic-muted block mt-0.5 leading-relaxed">{{ $group['days'] }}: {{ $group['hours'] }}</span>
                            @endforeach
                        @else
                            <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">{{ $branch['working_days'] }} • {{ $branch['working_hours'] }}</span>
                        @endif
                    </div>
                </div>
                <a href="/mobile/booking?branch_id={{ $branch['id'] }}" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                    {{ __('mobile.home.book_at_branch') }}
                </a>
            </div>
            @empty
                <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 text-center text-xs text-clinic-muted">
                    {{ __('mobile.home.no_branches_registered') }}
                </div>
            @endforelse
        </div>
    @endif
</section>
