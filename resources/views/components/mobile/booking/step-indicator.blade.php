@props([
    'activeStep' => 1,
])

{{-- 
    ==============================================================================
    🌟 Interactive Step Progress Indicator (Mobile Booking Wizard)
    Dynamic 3-step indicator with segmented lines and state-responsive badges.
    ==============================================================================
--}}
<div class="bg-clinic-card border border-clinic-border rounded-2xl p-3.5 shadow-2xs">
    <div class="flex items-start justify-between relative">
        
        <!-- Connecting Track: Segment 1 (Between Step 1 and Step 2) -->
        <div class="absolute top-4 right-[16%] left-[50%] -translate-y-1/2 h-0.5 bg-clinic-border/80 z-0"></div>
        <div id="step-track-1" class="absolute top-4 right-[16%] left-[50%] -translate-y-1/2 h-0.5 bg-clinic-border/80 z-0 transition-all duration-300"></div>

        <!-- Connecting Track: Segment 2 (Between Step 2 and Step 3) -->
        <div class="absolute top-4 right-[50%] left-[16%] -translate-y-1/2 h-0.5 bg-clinic-border/80 z-0"></div>
        <div id="step-track-2" class="absolute top-4 right-[50%] left-[16%] -translate-y-1/2 h-0.5 bg-clinic-border/80 z-0 transition-all duration-300"></div>

        <!-- Step 1: Branch & Service -->
        <div id="step-indicator-1" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-1" class="w-8 h-8 rounded-full bg-clinic-primary text-white font-black text-xs flex items-center justify-center shadow-md border-2 border-clinic-primary transition-all">
                <span>1</span>
            </div>
            <span id="step-label-1" class="text-[10px] font-black text-clinic-primary transition-colors">الخدمة والفرع</span>
        </div>

        <!-- Step 2: Date & Time -->
        <div id="step-indicator-2" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-2" class="w-8 h-8 rounded-full bg-white dark:bg-slate-900 text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-xs">
                <span>2</span>
            </div>
            <span id="step-label-2" class="text-[10px] font-bold text-clinic-muted transition-colors">الموعد والتاريخ</span>
        </div>

        <!-- Step 3: Patient & Confirmation -->
        <div id="step-indicator-3" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-3" class="w-8 h-8 rounded-full bg-white dark:bg-slate-900 text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all">
                <span>3</span>
            </div>
            <span id="step-label-3" class="text-[10px] font-medium text-clinic-muted transition-colors">تأكيد الحجز</span>
        </div>

    </div>
</div>
