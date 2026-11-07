@props([
    'currentTurn' => null,
    'currentTurnDisplay' => null,
    'currentTurnSubtitle' => null,
    'myTurn' => null,
    'remainingPatients' => null,
    'remainingLabel' => null,
    'estimatedWaitTime' => 'غير متاح',
    'isToday' => false,
    'isFuture' => false,
    'appointmentDateFormatted' => '',
    'appointmentTimeFormatted' => '',
])

{{--
    ==============================================================================
    🌟 Realtime Queue Tracker Hero Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 sm:p-5 shadow-xs text-center space-y-3.5 relative overflow-hidden select-none">
    <!-- Top Context Badge -->
    <div class="flex items-center justify-center">
        @if ($isToday)
            <div class="inline-flex items-center gap-2 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 px-3.5 py-1.5 rounded-full text-xs font-bold border border-emerald-500/20">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span>طابور اليوم المباشر</span>
            </div>
        @elseif ($isFuture)
            <div class="inline-flex items-center gap-1.5 bg-clinic-primary-light/70 dark:bg-clinic-primary/10 text-clinic-primary px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-primary/25">
                <span class="material-symbols-outlined text-[15px]">event</span>
                <span>موعد قادم: {{ $appointmentDateFormatted }}</span>
            </div>
        @else
            <div class="inline-flex items-center gap-1.5 bg-clinic-bg-subtle text-clinic-muted px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-border">
                <span class="material-symbols-outlined text-[15px]">info</span>
                <span>آخر بيانات طابور مسجلة</span>
            </div>
        @endif
    </div>

    @if ($isFuture)
        <!-- Future Appointment Informational Guidance Card -->
        <div class="bg-clinic-primary-light/40 dark:bg-clinic-primary/10 border border-clinic-primary/20 rounded-2xl p-3 text-right flex items-start gap-2.5">
            <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">verified</span>
            <div class="text-[11px] text-clinic-text leading-relaxed font-medium">
                <span class="font-black block text-clinic-primary">موعدك مؤكد ليوم {{ $appointmentDateFormatted }} {{ $appointmentTimeFormatted ? '— '.$appointmentTimeFormatted : '' }}</span>
                رقم دورك محجوز مسبقاً في جدول العيادة. يتفعل الطابور المباشر تلقائياً فور بدء الطبيب لجلسة الكشف في يوم الموعد.
            </div>
        </div>
    @endif

    <!-- Dual Turn Numbers Grid (High Contrast & Distinct Visual Hierarchy) -->
    <div class="grid grid-cols-2 gap-2.5 pt-0.5">
        <!-- الدور الحالي عند الطبيب (Emerald Live Theme) -->
        <div class="bg-gradient-to-b from-emerald-500/10 to-emerald-500/5 p-3.5 rounded-2xl border border-emerald-500/25 flex flex-col justify-between text-center transition-all shadow-2xs min-w-0">
            <span class="text-[10px] text-emerald-700 dark:text-emerald-300 font-bold block">الدور الحالي بالعيادة</span>
            <div class="my-1.5 flex items-center justify-center min-h-[38px]">
                @if ($currentTurn && is_numeric($currentTurn))
                    <span class="text-3xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight" id="current-turn-num">#{{ $currentTurn }}</span>
                @else
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-sans tracking-normal leading-snug px-1" id="current-turn-num">
                        {{ $currentTurnDisplay ?? ($isFuture ? 'ينشط يوم الكشف' : 'في الانتظار') }}
                    </span>
                @endif
            </div>
            <span class="text-[9.5px] font-bold text-clinic-muted block leading-tight px-0.5" title="{{ $currentTurnSubtitle ?? '' }}">
                {{ $currentTurnSubtitle ?? ($isFuture ? 'عند بدء كشف الطبيب' : 'في انتظار بدء الكشف') }}
            </span>
        </div>

        <!-- دور المريض (Clinic Primary VIP Theme) -->
        <div class="bg-gradient-to-b from-clinic-primary/15 to-clinic-primary/5 p-3.5 rounded-2xl border-2 border-clinic-primary/40 flex flex-col justify-between text-center shadow-xs transition-all relative min-w-0">
            <span class="text-[10px] text-clinic-primary font-black block">رقم دورك أنت</span>
            <div class="my-1.5 flex items-center justify-center min-h-[38px]">
                @if ($myTurn && is_numeric($myTurn))
                    <span class="text-3xl font-black text-clinic-primary font-mono tracking-tight" id="my-turn-num">#{{ $myTurn }}</span>
                @else
                    <span class="text-sm font-black text-clinic-primary font-sans tracking-normal leading-snug px-1" id="my-turn-num">
                        {{ $myTurn ? '#'.$myTurn : 'مؤكد' }}
                    </span>
                @endif
            </div>
            <div class="w-full min-w-0 flex justify-center">
                <span class="w-full max-w-full text-[9.5px] text-clinic-primary font-bold bg-clinic-primary/10 px-1.5 py-0.5 rounded-full block text-center min-w-0" title="{{ $remainingLabel ?? '' }}">
                    {{ $remainingLabel ?? ($isToday ? 'أنت التالي في الدور 🎯' : 'حسب حجزك المؤكد') }}
                </span>
            </div>
        </div>
    </div>

    <!-- شريط الوقت المتوقع للانتظار المدمج مع مؤشر تقدم -->
    <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 text-xs">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-clinic-muted font-bold text-[11px] shrink-0">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">timer</span>
                <span>الوقت التقديري لدخولك:</span>
            </div>
            <span class="font-sans font-black text-clinic-primary text-xs shrink-0 text-left" id="estimated-wait-time">
                {{ $estimatedWaitTime }}
            </span>
        </div>
    </div>
</div>
