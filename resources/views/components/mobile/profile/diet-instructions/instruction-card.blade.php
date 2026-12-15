@props(['plan'])

@php
    $color = $plan['color'] ?? 'blue';
    $styles = match($color) {
        'emerald' => [
            'iconBg' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
            'badge' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20',
            'summaryBg' => 'bg-emerald-500/5 border-emerald-500/15 text-emerald-950 dark:text-emerald-100',
            'checkActive' => 'text-emerald-500',
            'borderAccent' => 'border-s-4 border-s-emerald-500',
        ],
        'purple' => [
            'iconBg' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/25',
            'badge' => 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border-purple-500/20',
            'summaryBg' => 'bg-purple-500/5 border-purple-500/15 text-purple-950 dark:text-purple-100',
            'checkActive' => 'text-purple-500',
            'borderAccent' => 'border-s-4 border-s-purple-500',
        ],
        default => [
            'iconBg' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/25',
            'badge' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-500/20',
            'summaryBg' => 'bg-blue-500/5 border-blue-500/15 text-blue-950 dark:text-blue-100',
            'checkActive' => 'text-blue-500',
            'borderAccent' => 'border-s-4 border-s-blue-500',
        ],
    };
@endphp

<div class="diet-instruction-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 transition-all duration-300"
     data-category="{{ $plan['category'] ?? __('mobile.profile.components.diet_cat_general') }}"
     data-id="{{ $plan['id'] ?? '' }}">

    <!-- رأس البطاقة: الصف الأول: الأيقونة والتصنيف وزر التنبيه -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="w-10 h-10 rounded-2xl {{ $styles['iconBg'] }} flex items-center justify-center shrink-0 border shadow-2xs">
                <span class="material-symbols-outlined text-[20px]">{{ $plan['icon'] ?? 'health_and_safety' }}</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full {{ $styles['badge'] }} border inline-block">
                    {{ $plan['category'] ?? __('mobile.profile.components.diet_cat_general') }}
                </span>
                <span
                    class="text-[9px] text-clinic-muted font-bold flex items-center gap-1 bg-clinic-bg-subtle px-2 py-0.5 rounded-full border border-clinic-border">
                    <span class="material-symbols-outlined text-[12px] text-clinic-primary">schedule</span>
                    {{ __('mobile.profile.components.diet_continuous_badge') }}
                </span>
            </div>
        </div>

        <!-- زر تذكير يومي -->
        <button type="button"
                data-on-click="window.toggleDietReminder && window.toggleDietReminder(this)"
                class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-border/60 text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border shrink-0 transition-colors cursor-pointer"
                title="{{ __('mobile.profile.components.diet_daily_reminder_title') }}">
            <span class="material-symbols-outlined text-[16px]">notifications_active</span>
        </button>
    </div>

    <!-- عنوان الخطة العلاجية (كامل العرض وبمحاذاة تامة) -->
    <h4 class="text-xs font-black text-clinic-text leading-snug pt-0.5">{{ $plan['title'] ?? __('mobile.profile.components.diet_plan_default_title') }}</h4>

    <!-- الهدف الأساسي (Core Goal Box) -->
    <div class="p-3 rounded-2xl {{ $styles['summaryBg'] }} border space-y-1 text-start">
        <div class="flex items-center gap-1.5 text-[10px] font-black text-clinic-muted">
            <span class="material-symbols-outlined text-[15px] {{ $styles['checkActive'] }}">flag</span>
            <span>{{ $plan['goal_label'] ?? __('mobile.profile.components.diet_goal_default') }}</span>
        </div>
        <p class="text-[11px] font-bold text-clinic-text leading-relaxed">
            {{ $plan['summary'] ?? '' }}
        </p>
    </div>

    <!-- قائمة التوصيات التفاعلية (Interactive Checklist) -->
    <div class="space-y-2 pt-0.5">
        <div class="flex items-center justify-between text-[10px] font-black text-clinic-muted">
            <span class="flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">checklist</span>
                <span>{{ __('mobile.profile.components.diet_checklist_heading') }}</span>
            </span>
            <span
                class="text-[9px] font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-full border border-clinic-primary/20 adherence-counter">
                {{ __('mobile.profile.diet_tap_to_check') }}
            </span>
        </div>

        <div class="space-y-2">
            @foreach (($plan['tips'] ?? []) as $idx => $tip)
                <div
                    class="tip-checkbox-item group flex items-start gap-3 p-2.5 rounded-2xl hover:bg-clinic-bg-subtle/80 border border-transparent hover:border-clinic-border/60 transition-all cursor-pointer select-none"
                    data-on-click="window.toggleTipItem && window.toggleTipItem(this)">
                    <!-- مربع الاختيار المصمم باحترافية -->
                    <div
                        class="w-5.5 h-5.5 rounded-lg border-2 border-clinic-border bg-clinic-card group-hover:border-clinic-primary/60 flex items-center justify-center shrink-0 mt-0.5 transition-all tip-checkbox-box shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-white transition-all transform scale-0 tip-checkbox-svg" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-clinic-text leading-relaxed flex-1 tip-text transition-all">
                        {{ $tip }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

</div>
