@props([
    'activeStep' => 1,
])

{{-- 
    ==============================================================================
    🌟 Interactive Step Progress Indicator (Mobile Booking Wizard)
    Dynamic 3-step indicator with continuous progress bar and responsive badges.
    ==============================================================================
--}}
<div class="bg-clinic-card border border-clinic-border rounded-2xl p-3.5 shadow-2xs select-none">
    <div class="flex items-start justify-between relative">
        
        <!-- Continuous Connecting Track (Spans perfectly between Circle 1 and Circle 3) -->
        <div class="absolute top-4 right-[16%] left-[16%] -translate-y-1/2 h-0.5 bg-clinic-border z-0 overflow-hidden rounded-full">
            <div id="step-progress-line" class="h-full bg-clinic-primary transition-all duration-300 w-0"></div>
        </div>

        <!-- Step 1: Branch & Service -->
        <div id="step-indicator-1" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-1" class="w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all">
                <span>1</span>
            </div>
            <span id="step-label-1" class="text-[10px] font-black text-clinic-primary transition-colors">الخدمة والفرع</span>
        </div>

        <!-- Step 2: Date & Time -->
        <div id="step-indicator-2" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-2" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-2xs">
                <span>2</span>
            </div>
            <span id="step-label-2" class="text-[10px] font-bold text-clinic-muted transition-colors">الموعد والتاريخ</span>
        </div>

        <!-- Step 3: Patient & Confirmation -->
        <div id="step-indicator-3" class="relative z-10 flex flex-col items-center gap-1.5 flex-1 text-center cursor-pointer select-none">
            <div id="step-circle-3" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-2xs">
                <span>3</span>
            </div>
            <span id="step-label-3" class="text-[10px] font-medium text-clinic-muted transition-colors">تأكيد الحجز</span>
        </div>

    </div>
</div>
