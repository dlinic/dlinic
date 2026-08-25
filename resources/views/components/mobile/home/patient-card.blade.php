@props([
    'patientId' => '#8472',
    'patientName' => 'محمد عبد الله',
    'statusSummary' => 'خطة علاجك مستقرة وممتازة. موعد استشارتك القادم بعد 3 أيام في فرع المعادي.',
    'bp' => '120/80',
    'bpStatus' => 'طبيعي',
    'hr' => '74 bpm',
    'hrStatus' => 'منتظم',
    'rx' => '2 علاج نشط',
    'rxStatus' => 'نشطة',
    'followUpStatus' => 'متابعة مجانية سارية',
])

{{--
    ==============================================================================
    🌟 Patient Health Cockpit Card Component
    Primary health dashboard card displaying vitals and medical status.
    ==============================================================================
--}}
<section class="clinic-patient-gradient text-white rounded-3xl p-5 relative overflow-hidden shadow-[0_15px_35px_-10px_rgba(13,148,136,0.35)] border border-white/25 space-y-4">
    <!-- Soft Background Ambient Glows -->
    <div class="absolute -top-12 -right-12 w-48 h-48 bg-clinic-accent/20 rounded-full blur-2xl pointer-events-none"></div>
    <div class="absolute -bottom-12 -left-12 w-40 h-40 bg-clinic-primary/20 rounded-full blur-2xl pointer-events-none"></div>

    <div class="relative z-10 space-y-3.5">
        <!-- Card Header: Greeting & Active File Badge -->
        <div class="flex justify-between items-start">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                    <span>ملف طبي نشط • {{ $patientId }}</span>
                </div>
                <h2 id="patient-greeting" class="text-base font-black text-white tracking-tight">أهلاً بك، {{ $patientName }} 👋</h2>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0 shadow-xs">
                <span class="material-symbols-outlined text-[22px] animate-pulse-subtle" aria-hidden="true">ecg_heart</span>
            </div>
        </div>

        <!-- Health Status Summary Box -->
        <div class="bg-black/15 rounded-2xl p-2.5 border border-white/10 flex items-center gap-2.5 text-xs text-white/95">
            <span class="material-symbols-outlined text-white text-[20px] shrink-0" aria-hidden="true">verified</span>
            <p id="patient-status-summary" class="text-[11px] font-medium leading-relaxed">
                {{ $statusSummary }}
            </p>
        </div>

        <!-- Vitals Chips Grid (Blood Pressure, Heart Rate, Active Prescriptions) -->
        <div class="grid grid-cols-3 gap-2.5 pt-0.5">
            <!-- 1. Blood Pressure -->
            <div class="bg-white/10 hover:bg-white/15 transition-colors rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs">
                <span class="material-symbols-outlined text-[19px] text-emerald-200" aria-hidden="true">speed</span>
                <span class="text-[10px] text-white/85 font-bold whitespace-nowrap">ضغط الدم</span>
                <span id="vital-bp" class="text-sm font-black text-white tracking-tight" dir="ltr">{{ $bp }}</span>
                <span class="text-[9px] text-emerald-100 font-bold px-2 py-0.5 rounded-full bg-emerald-500/25 border border-emerald-400/30 whitespace-nowrap">{{ $bpStatus }}</span>
            </div>

            <!-- 2. Heart Rate -->
            <div class="bg-white/10 hover:bg-white/15 transition-colors rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs">
                <span class="material-symbols-outlined text-[19px] text-sky-200" aria-hidden="true">favorite</span>
                <span class="text-[10px] text-white/85 font-bold whitespace-nowrap">معدل النبض</span>
                <span id="vital-hr" class="text-sm font-black text-white tracking-tight" dir="ltr">{{ $hr }}</span>
                <span class="text-[9px] text-sky-100 font-bold px-2 py-0.5 rounded-full bg-sky-500/25 border border-sky-400/30 whitespace-nowrap">{{ $hrStatus }}</span>
            </div>

            <!-- 3. Prescriptions -->
            <div class="bg-white/10 hover:bg-white/15 transition-colors rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs">
                <span class="material-symbols-outlined text-[19px] text-amber-200" aria-hidden="true">prescriptions</span>
                <span class="text-[10px] text-white/85 font-bold whitespace-nowrap">الأدوية</span>
                <span id="vital-rx" class="text-sm font-black text-white tracking-tight">{{ $rx }}</span>
                <span class="text-[9px] text-amber-100 font-bold px-2 py-0.5 rounded-full bg-amber-500/25 border border-amber-400/30 whitespace-nowrap">{{ $rxStatus }}</span>
            </div>
        </div>

        <!-- Card Footer: Quick Action & Follow-up Status -->
        <div class="pt-2 flex items-center justify-between border-t border-white/15 gap-2">
            <a href="/mobile/profile" class="bg-white hover:bg-white/90 text-clinic-primary font-black px-4 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm active:scale-95 transition-all whitespace-nowrap shrink-0">
                <span>الروشتات والتحاليل</span>
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_back</span>
            </a>
            <div class="flex items-center gap-1.5 text-[10px] text-white/95 font-bold whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-clinic-success shadow-xs shrink-0"></span>
                <span>{{ $followUpStatus }}</span>
            </div>
        </div>
    </div>
</section>
