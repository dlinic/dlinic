@props([
    'activeStep' => 1,
])

{{-- 
    ==============================================================================
    🌟 Interactive Step Progress Indicator (Mobile Booking Wizard)
    Dynamic 3-step indicator with continuous progress bar and responsive badges.
    ==============================================================================
--}}
<div class="px-1 py-1 select-none">
    <div class="flex items-center justify-between relative max-w-sm mx-auto">
        <!-- Connecting Track Line -->
        <div class="absolute top-4 right-[15%] left-[15%] -translate-y-1/2 h-1 bg-clinic-border/70 z-0 rounded-full overflow-hidden">
            <div id="step-progress-line" class="h-full bg-gradient-to-l from-clinic-primary to-clinic-accent transition-all duration-300 w-0 rounded-full"></div>
        </div>

        <!-- Step 1: Branch & Service -->
        <div id="step-indicator-1" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none group">
            <div id="step-circle-1" class="w-8 h-8 rounded-full bg-clinic-primary text-white font-black text-xs flex items-center justify-center shadow-md shadow-clinic-primary/20 ring-4 ring-clinic-primary/10 transition-all duration-200">
                <span>1</span>
            </div>
            <span id="step-label-1" class="text-[11px] font-black text-clinic-primary transition-colors">الخدمة والفرع</span>
        </div>

        <!-- Step 2: Date & Time -->
        <div id="step-indicator-2" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none group">
            <div id="step-circle-2" class="w-8 h-8 rounded-full bg-clinic-card text-clinic-muted font-bold text-xs flex items-center justify-center border border-clinic-border transition-all duration-200 shadow-2xs">
                <span>2</span>
            </div>
            <span id="step-label-2" class="text-[11px] font-bold text-clinic-muted transition-colors">الموعد والتاريخ</span>
        </div>

        <!-- Step 3: Patient & Confirmation -->
        <div id="step-indicator-3" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none group">
            <div id="step-circle-3" class="w-8 h-8 rounded-full bg-clinic-card text-clinic-muted font-bold text-xs flex items-center justify-center border border-clinic-border transition-all duration-200 shadow-2xs">
                <span>3</span>
            </div>
            <span id="step-label-3" class="text-[11px] font-medium text-clinic-muted transition-colors">تأكيد الحجز</span>
        </div>
    </div>
</div>
