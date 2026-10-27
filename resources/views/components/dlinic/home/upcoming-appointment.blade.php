@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'month' => 'أكتوبر',
    'day' => '19',
    'type' => 'استشارة طب ومتابعة',
    'time' => 'الخميس 19 أكتوبر',
    'branch' => 'الفرع الرئيسي - المعادي',
    'prep' => 'يرجى احضار شريط الدواء الحالي ورسم القلب الأخير للكشف',
    'status' => 'مؤكد',
])

<section class="space-y-2.5">

    <!-- Section Header -->
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-[#0875D1]">event_upcoming</span>
            <h2 class="text-xs font-black text-dlinic-text tracking-tight">موعدك القادم مع {{ $doctorName }}</h2>
        </div>
        <a href="/mobile/appointments" class="text-[11px] text-[#0875D1] font-bold hover:underline flex items-center gap-0.5">
            <span>سجل المواعيد</span>
            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
        </a>
    </div>

    <!-- The Appointment Card -->
    <div class="bg-dlinic-card rounded-2xl p-3.5 border border-[#0875D1]/25 shadow-sm space-y-3 relative overflow-hidden transition-colors">
        
        <!-- Header: Date Capsule + Meta + Status -->
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <!-- Date Capsule -->
                <div class="w-12 h-12 rounded-xl bg-[#DCEFFF] border border-[#BFDFFA] text-[#0759A8] flex flex-col items-center justify-center shrink-0">
                    <span class="text-[9px] font-bold uppercase leading-none">{{ $month }}</span>
                    <span class="text-base font-black leading-none mt-1 font-mono">{{ $day }}</span>
                </div>

                <!-- Title & Doctor -->
                <div class="min-w-0">
                    <h3 class="text-xs font-black text-dlinic-text truncate">{{ $type }}</h3>
                    <div class="flex items-center gap-1 text-[10px] text-dlinic-muted mt-0.5">
                        <span class="material-symbols-outlined text-[13px] text-[#0875D1]">stethoscope</span>
                        <span class="truncate">{{ $doctorName }}</span>
                    </div>
                </div>
            </div>

            <!-- Confirmed Status Badge -->
            <span class="px-2 py-0.5 rounded-full bg-[#DCFCE7] text-[#16A34A] text-[9px] font-bold flex items-center gap-1 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A] animate-pulse"></span>
                <span>{{ $status }}</span>
            </span>
        </div>

        <!-- 2 Meta Info Chips: Time & Branch -->
        <div class="grid grid-cols-2 gap-2 text-[10px]">
            <div class="p-2 rounded-xl bg-dlinic-bg-subtle border border-dlinic-border flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[16px] text-[#0875D1] shrink-0">schedule</span>
                <div class="min-w-0">
                    <span class="text-[8px] text-dlinic-muted block">الوقت المحدد</span>
                    <span class="font-bold text-dlinic-text truncate block mt-0.5">{{ $time }}</span>
                </div>
            </div>

            <div class="p-2 rounded-xl bg-dlinic-bg-subtle border border-dlinic-border flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[16px] text-[#0875D1] shrink-0">location_on</span>
                <div class="min-w-0">
                    <span class="text-[8px] text-dlinic-muted block">الفرع</span>
                    <span class="font-bold text-dlinic-text truncate block mt-0.5">{{ $branch }}</span>
                </div>
            </div>
        </div>

        <!-- Preparation Notice Strip (Orange Alert) -->
        <div class="p-2 rounded-xl bg-[#FFFBEB] dark:bg-amber-950/30 border border-[#FEF3C7] dark:border-amber-800/40 flex items-center gap-2 text-[10px] text-[#D97706] dark:text-amber-300">
            <span class="material-symbols-outlined text-[16px] shrink-0">info</span>
            <span class="font-medium leading-relaxed">{{ $prep }}</span>
        </div>

        <!-- Bottom Actions Row -->
        <div class="flex items-center gap-2 pt-0.5">
            <!-- Primary CTA: عرض تذكرة الكشف -->
            <a href="/mobile/booking/success" class="flex-1 py-2.5 px-3 rounded-xl bg-[#0875D1] hover:bg-[#0759A8] text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm shadow-blue-500/20 active:scale-[0.98] transition-all">
                <span class="material-symbols-outlined text-[17px]">qr_code_scanner</span>
                <span>عرض تذكرة الكشف</span>
            </a>

            <!-- Map Icon Button -->
            <a href="https://maps.google.com" target="_blank" title="الاتجاهات على الخريطة" class="w-10 h-10 rounded-xl bg-dlinic-bg-subtle hover:bg-[#DCEFFF] text-[#0759A8] border border-dlinic-border flex items-center justify-center transition-colors active:scale-95 shrink-0">
                <span class="material-symbols-outlined text-[18px]">near_me</span>
            </a>

            <!-- Chat Icon Button -->
            <a href="/mobile/chat" title="محادثة بخصوص الموعد" class="w-10 h-10 rounded-xl bg-dlinic-bg-subtle hover:bg-[#DCEFFF] text-[#0759A8] border border-dlinic-border flex items-center justify-center transition-colors active:scale-95 shrink-0">
                <span class="material-symbols-outlined text-[18px]">chat</span>
            </a>
        </div>

    </div>

</section>
