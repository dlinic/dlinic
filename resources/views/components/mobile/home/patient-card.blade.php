@props([
    'patientId' => '—',
    'patientName' => 'مريضنا العزيز',
    'patientAvatar' => null,
    'statusSummary' => 'ملخص البيانات المسجلة في ملفك لدى العيادة.',
    'bp' => 'غير مسجل',
    'bpStatus' => 'غير مسجل',
    'hr' => 'غير مسجل',
    'hrStatus' => 'غير مسجل',
    'rx' => '0 وصفة',
    'rxStatus' => 'لا يوجد',
    'followUpStatus' => 'لا يوجد موعد قادم',
])

{{--
    ==============================================================================
    🌟 Patient Health Cockpit Card Component
    Primary health dashboard card displaying vitals and medical status.
    ==============================================================================
--}}
<section class="mesh-gradient text-white rounded-3xl p-5 relative overflow-hidden shadow-lg border border-white/15 space-y-4">
    <!-- خلفية زخرفية ناعمة لخط النبض -->
    <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

    <div class="relative z-10 space-y-3.5">
        <!-- رأس الكارت: الترحيب والملف الطبي -->
        <div class="flex justify-between items-start">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>ملف طبي نشط • {{ $patientId }}</span>
                </div>
                <h2 id="patient-greeting" class="text-base font-black text-white tracking-tight">أهلاً بك، {{ $patientName }} 👋</h2>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/25 overflow-hidden flex items-center justify-center text-white shrink-0 shadow-xs">
                @if ($patientAvatar)
                    <img src="{{ $patientAvatar }}" alt="صورة {{ $patientName }}" class="w-full h-full object-cover">
                @else
                    <span class="material-symbols-outlined text-[22px] animate-pulse-subtle" aria-hidden="true">ecg_heart</span>
                @endif
            </div>
        </div>

        <!-- الملخص الطبي المريح للمريض -->
        <div class="bg-black/15 rounded-2xl p-2.5 border border-white/10 flex items-center gap-2.5 text-xs text-white/95">
            <span class="material-symbols-outlined text-emerald-300 text-[20px] shrink-0" aria-hidden="true">verified</span>
            <p id="patient-status-summary" class="text-[11px] font-medium leading-relaxed">
                {{ $statusSummary }}
            </p>
        </div>

        <!-- القياسات الحيوية الثلاثة (Spacious Precision Vitals Chips) -->
        <div class="grid grid-cols-3 gap-2.5 pt-0.5">
            <!-- 1. ضغط الدم -->
            <a href="/mobile/tracker" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-200">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">speed</span>
                </div>
                <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">ضغط الدم</span>
                <span id="vital-bp" class="text-sm font-black text-white tracking-tight" dir="ltr">{{ $bp }}</span>
                <span class="text-[9px] text-emerald-300 font-bold px-2 py-0.5 rounded-full bg-emerald-500/25 whitespace-nowrap">{{ $bpStatus }}</span>
            </a>

            <!-- 2. النبض -->
            <a href="/mobile/tracker" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-rose-200">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">favorite</span>
                </div>
                <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">معدل النبض</span>
                <span id="vital-hr" class="text-sm font-black text-white tracking-tight" dir="ltr">{{ $hr }}</span>
                <span class="text-[9px] text-sky-200 font-bold px-2 py-0.5 rounded-full bg-sky-500/25 whitespace-nowrap">{{ $hrStatus }}</span>
            </a>

            <!-- 3. الأدوية -->
            <a href="/mobile/profile" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-amber-200">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">prescriptions</span>
                </div>
                <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">الأدوية</span>
                <span id="vital-rx" class="text-sm font-black text-white tracking-tight">{{ $rx }}</span>
                <span class="text-[9px] text-amber-200 font-bold px-2 py-0.5 rounded-full bg-amber-500/25 whitespace-nowrap">{{ $rxStatus }}</span>
            </a>
        </div>

        <!-- أسفل البطاقة: زر الإجراء السريع وحالة المتابعة -->
        <div class="pt-2 flex items-center justify-between border-t border-white/15 gap-2">
            <a href="/mobile/profile" class="bg-white hover:bg-white/90 text-clinic-primary font-black px-4 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm active:scale-95 transition-all whitespace-nowrap shrink-0">
                <span>الروشتات والتحاليل</span>
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_back</span>
            </a>
            <div class="flex items-center gap-1.5 text-[10px] text-white/95 font-bold whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_#34d399] shrink-0"></span>
                <span>{{ $followUpStatus }}</span>
            </div>
        </div>
    </div>
</section>
