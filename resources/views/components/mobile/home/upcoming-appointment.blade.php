@props([
    'doctorName' => 'د. أحمد خليل',
    'upcomingMonth' => 'أكتوبر',
    'upcomingDate' => '19',
    'upcomingType' => 'كشف استشاري ومتابعة القلب',
    'upcomingDoctor' => 'كشف حضوري بالعيادة',
    'upcomingTime' => 'الخميس 04:30 م',
    'upcomingBranch' => 'فرع المعادي',
    'upcomingPrep' => 'يرجى إحضار شريط الدواء الحالي ورسم القلب الأخير للكشف',
    'status' => 'مؤكد',
    'manageHref' => '/booking/success',
    'mapHref' => 'https://maps.google.com',
    'chatHref' => '/chat',
])

{{--
    ==============================================================================
    🌟 Upcoming Appointment Spotlight Component
    Shows confirmed appointment details, preparation instructions, and map action.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <!-- Section Header with View All Action -->
    <x-mobile.section-title 
        title="موعدك القادم مع {{ $doctorName }}" 
        icon="calendar_clock" 
        actionText="عرض الكل" 
        actionHref="/appointments" 
    />

    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-3.5 shadow-sm space-y-3 relative overflow-hidden">
        <div class="absolute top-0 right-0 bottom-0 w-1 bg-clinic-primary"></div>

        <!-- Header Row: Date Capsule + Info + Status Badge -->
        <div class="flex items-start justify-between gap-2.5 pr-1">
            <div class="flex items-center gap-2.5 min-w-0">
                <!-- Date Capsule -->
                <div class="w-12 h-12 bg-clinic-primary-soft border border-clinic-border rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs">
                    <span class="text-[9px] font-bold text-clinic-primary uppercase leading-none">{{ $upcomingMonth }}</span>
                    <span class="text-clinic-primary font-black text-base leading-none mt-1">{{ $upcomingDate }}</span>
                </div>
                <!-- Title & Modality -->
                <div class="min-w-0">
                    <h3 id="apt-type" class="text-xs text-clinic-text font-bold leading-tight truncate">{{ $upcomingType }}</h3>
                    <div class="flex items-center gap-1 text-clinic-muted text-[10px] mt-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0" aria-hidden="true">stethoscope</span>
                        <span id="apt-doctor" class="font-medium truncate">{{ $upcomingDoctor }}</span>
                    </div>
                </div>
            </div>
            
            <!-- Confirmed Badge -->
            <span id="apt-status" class="px-2 py-0.5 bg-clinic-success-light text-clinic-success font-bold rounded-full text-[9px] flex items-center gap-1 border border-clinic-border shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                <span>{{ $status }}</span>
            </span>
        </div>

        <!-- Meta Chips Grid (Time & Branch) -->
        <div class="grid grid-cols-2 gap-2 py-2 border-y border-clinic-border text-xs">
            <div class="flex items-center gap-2 bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border min-w-0">
                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">الوقت المحدد</span>
                    <span id="apt-time" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">{{ $upcomingTime }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2 bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border min-w-0">
                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">location_on</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">الفرع</span>
                    <span id="apt-branch" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">{{ $upcomingBranch }}</span>
                </div>
            </div>
        </div>

        <!-- Preparation / Instructions Box -->
        <div class="bg-clinic-warning-light border border-clinic-border rounded-xl p-2.5 flex items-center gap-2 text-[10px] text-clinic-warning">
            <span class="material-symbols-outlined text-[16px] text-clinic-warning shrink-0" aria-hidden="true">info</span>
            <span class="font-medium text-clinic-text leading-relaxed">{{ $upcomingPrep }}</span>
        </div>

        <!-- Action Buttons -->
        <div class="flex gap-2 pt-0.5">
            <a href="{{ $manageHref }}" class="flex-1 py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-xs rounded-xl text-center flex items-center justify-center gap-1.5 shadow-xs transition-all">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">qr_code_2</span>
                <span>عرض تذكرة الكشف</span>
            </a>
            <a href="{{ $mapHref }}" target="_blank" class="w-10 h-10 bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-border active:scale-95 transition-all" title="الاتجاهات على الخريطة" aria-label="الاتجاهات على الخريطة">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">directions</span>
            </a>
            <a href="{{ $chatHref }}" class="w-10 h-10 bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-border active:scale-95 transition-all" title="محادثة بخصوص الموعد" aria-label="محادثة بخصوص الموعد">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
            </a>
        </div>
    </div>
</section>
