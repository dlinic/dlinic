@props([
    'stats' => []
])

@php
    $avgBp = $stats['average_bp'] ?? '121/80';
    $avgPulse = $stats['average_pulse'] ?? 74;
    $status = $stats['status_overall'] ?? __('mobile.profile.components.bp_stats_status_default');
    $compliance = $stats['compliance_rate'] ?? '96%';
@endphp

<!-- 🌟 شريط ملخص قياسات الضغط والأزرار السريعة -->
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5 text-start select-none" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- صف المؤشرات العامة العلوية -->
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/60 pb-3">
        <div class="flex items-center gap-2.5">
            <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0">
                <span class="material-symbols-outlined text-[22px]">vital_signs</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_stats_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.bp_stats_subtitle') }}</p>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[10px] font-black shrink-0">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>{{ $status }}</span>
        </span>
    </div>

    <!-- شبكة الإحصائيات السريعة الثلاثية -->
    <div class="grid grid-cols-3 gap-2">
        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 text-center space-y-0.5">
            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('mobile.profile.components.bp_avg_bp') }}</span>
            <span class="text-xs font-black text-clinic-primary font-mono block" dir="ltr">{{ $avgBp }}</span>
            <span class="text-[8px] text-clinic-muted font-mono block">mmHg</span>
        </div>

        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 text-center space-y-0.5">
            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('mobile.profile.components.bp_avg_pulse') }}</span>
            <div class="flex items-center justify-center gap-1">
                <span class="material-symbols-outlined text-[12px] text-rose-500 animate-pulse">favorite</span>
                <span class="text-xs font-black text-rose-500 font-mono block">{{ $avgPulse }}</span>
            </div>
            <span class="text-[8px] text-clinic-muted font-mono block">bpm</span>
        </div>

        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 text-center space-y-0.5">
            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('mobile.profile.components.bp_adherence') }}</span>
            <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 font-mono block">{{ $compliance }}</span>
            <span class="text-[8px] text-clinic-muted font-bold block">{{ __('mobile.profile.components.bp_adherence_good') }}</span>
        </div>
    </div>

    <!-- أزرار الإجراء السريعة (تسجيل قياس + إرشادات القياس) -->
    <div class="grid grid-cols-2 gap-2.5 pt-1 border-t border-clinic-border/60">
        <button type="button" 
                onclick="window.openLogReadingModal && window.openLogReadingModal()"
                class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">add_circle</span>
            <span>{{ __('mobile.profile.components.bp_log_new') }}</span>
        </button>

        <button type="button" 
                onclick="window.openDoctorAdviceModal && window.openDoctorAdviceModal()"
                class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/25 text-xs font-black py-2.5 rounded-2xl transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">health_and_safety</span>
            <span>{{ __('mobile.profile.components.bp_instructions_btn') }}</span>
        </button>
    </div>

</div>
