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

<section class="bg-dlinic-card rounded-[24px] p-4 border border-dlinic-border shadow-2xs space-y-3 relative overflow-hidden transition-all select-none">
    
    <!-- Top Row: Active File Badge + Follow Up Status -->
    <div class="flex items-center justify-between">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#DCEFFF] dark:bg-blue-950/60 text-[10px] font-bold text-[#0759A8] dark:text-[#38B5F2] border border-[#BFDFFA] dark:border-blue-900/50 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A] animate-pulse"></span>
            <span>ملف طبي نشط • {{ $patientId }}</span>
        </div>

        <div class="flex items-center gap-1 text-[10px] font-bold text-[#16A34A] bg-[#DCFCE7] dark:bg-emerald-950/50 px-2.5 py-1 rounded-full border border-emerald-200 dark:border-emerald-800/50">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
            <span>{{ $followUpStatus }}</span>
        </div>
    </div>

    <!-- Status Summary -->
    <p class="text-xs text-dlinic-muted font-medium leading-relaxed">
        {{ $statusSummary }}
    </p>

    <!-- 3 Vitals Metric Chips -->
    <div class="grid grid-cols-3 gap-2 pt-0.5">
        <!-- 1. ضغط الدم -->
        <a href="/mobile/tracker" class="bg-dlinic-bg-subtle hover:bg-[#DCEFFF]/40 transition-all rounded-2xl p-2.5 border border-dlinic-border text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95 group">
            <div class="w-7 h-7 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-[#0284C7] flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">speed</span>
            </div>
            <span class="text-[9px] text-dlinic-muted font-bold whitespace-nowrap">ضغط الدم</span>
            <span class="text-xs font-black text-dlinic-text font-mono tracking-tight my-0.5" dir="ltr">{{ $bp }}</span>
            <span class="text-[8px] text-[#16A34A] font-bold px-1.5 py-0.5 rounded-md bg-[#DCFCE7] dark:bg-emerald-950/60 whitespace-nowrap">{{ $bpStatus }}</span>
        </a>

        <!-- 2. معدل النبض -->
        <a href="/mobile/tracker" class="bg-dlinic-bg-subtle hover:bg-[#DCEFFF]/40 transition-all rounded-2xl p-2.5 border border-dlinic-border text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95 group">
            <div class="w-7 h-7 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-[#DC2626] flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">favorite</span>
            </div>
            <span class="text-[9px] text-dlinic-muted font-bold whitespace-nowrap">معدل النبض</span>
            <span class="text-xs font-black text-dlinic-text font-mono tracking-tight my-0.5" dir="ltr">{{ $hr }}</span>
            <span class="text-[8px] text-[#0284C7] font-bold px-1.5 py-0.5 rounded-md bg-[#E0F2FE] dark:bg-sky-950/60 whitespace-nowrap">{{ $hrStatus }}</span>
        </a>

        <!-- 3. الأدوية -->
        <a href="/mobile/profile/prescriptions" class="bg-dlinic-bg-subtle hover:bg-[#DCEFFF]/40 transition-all rounded-2xl p-2.5 border border-dlinic-border text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95 group">
            <div class="w-7 h-7 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-[#D97706] flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">prescriptions</span>
            </div>
            <span class="text-[9px] text-dlinic-muted font-bold whitespace-nowrap">الأدوية النشطة</span>
            <span class="text-xs font-black text-dlinic-text tracking-tight my-0.5">{{ $rx }}</span>
            <span class="text-[8px] text-[#D97706] font-bold px-1.5 py-0.5 rounded-md bg-[#FEF3C7] dark:bg-amber-950/60 whitespace-nowrap">{{ $rxStatus }}</span>
        </a>
    </div>

    <!-- Bottom Action Button: "الروشتات والتحاليل" -->
    <a href="/mobile/profile" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-[#0759A8] via-[#0875D1] to-[#00A6B5] hover:opacity-95 text-white font-bold text-xs flex items-center justify-between shadow-xs active:scale-[0.99] transition-all">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px]">bar_chart</span>
            <span class="text-xs font-black">الروشتات والتحاليل الطبية</span>
        </div>
        <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center">
            <span class="material-symbols-outlined text-[14px]">arrow_back</span>
        </div>
    </a>

</section>
