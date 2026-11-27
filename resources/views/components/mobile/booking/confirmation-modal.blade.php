@props([
    'doctorName' => null,
    'clinicName' => null,
])

{{-- 
    ==============================================================================
    🌟 Booking Success Digital Ticket Modal (Mobile Confirmation)
    Boarding-pass style ticket receipt with barcode, details & actions.
    ==============================================================================
--}}
<div id="booking-success-modal" 
     class="absolute inset-0 z-50 flex items-end justify-center pointer-events-none opacity-0 overflow-hidden transition-opacity duration-300"
     role="dialog"
     aria-modal="true"
     aria-labelledby="success-modal-title"
     aria-hidden="true">
    
    <!-- Backdrop Blur Overlay -->
    <div id="booking-success-backdrop" 
         class="absolute inset-0 bg-slate-950/80 backdrop-blur-xs transition-opacity duration-300"></div>

    <!-- Bottom Sheet Container -->
    <div id="booking-success-sheet" 
         class="relative w-full max-h-[94%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] transform transition-all duration-300 ease-out translate-y-full flex flex-col pointer-events-auto select-none overflow-y-auto hide-scrollbar">
        
        <!-- Pull Bar Indicator -->
        <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto mb-3"></div>

        <!-- Success Header Animation & Badge -->
        <div class="text-center space-y-2 pb-3">
            <div class="w-16 h-16 rounded-3xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-2 border-emerald-500/30 mx-auto flex items-center justify-center shadow-lg transform scale-105">
                <span class="material-symbols-outlined text-[36px] fill animate-pulse">verified</span>
            </div>
            <h3 id="success-modal-title" class="text-base font-black text-clinic-text">{{ __('mobile.booking.confirmation_modal.title') }}</h3>
            <p class="text-xs text-clinic-muted font-medium">{{ __('mobile.booking.confirmation_modal.subtitle') }}</p>
        </div>

        <!-- Digital Ticket Card (Boarding Pass Style) -->
        <div class="bg-clinic-bg-subtle border-2 border-clinic-border/80 rounded-3xl p-4 space-y-3 relative overflow-hidden shadow-2xs">
            <!-- Ticket Top Header -->
            <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">confirmation_number</span>
                    </div>
                    <div>
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ __('mobile.booking.confirmation_modal.booking_id_label') }}</span>
                        <span id="confirmed-booking-code" class="text-xs font-black text-clinic-primary font-mono" dir="ltr">--</span>
                    </div>
                </div>
                <span class="text-[9px] font-black px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">
                    {{ __('mobile.booking.confirmation_modal.officially_confirmed') }}
                </span>
            </div>

            <!-- Doctor & Branch Info -->
            <div class="space-y-2 text-xs">
                <!-- Doctor -->
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">stethoscope</span>
                    <span class="font-black text-clinic-text">{{ $doctorName ? ($clinicName ? "{$doctorName} ({$clinicName})" : $doctorName) : ($clinicName ?: '--') }}</span>
                </div>

                <!-- Branch -->
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 mt-0.5">apartment</span>
                    <div class="min-w-0">
                        <span id="confirmed-branch-name" class="font-black text-clinic-text block">{{ __('mobile.booking.confirmation_modal.loading_branch') }}</span>
                        <span id="confirmed-branch-address" class="text-[10px] text-clinic-muted block truncate">--</span>
                    </div>
                </div>
            </div>

            <!-- Ticket Perforated Dotted Divider -->
            <div class="relative py-1">
                <div class="border-t-2 border-dashed border-clinic-border/80"></div>
                <div class="absolute -right-7 -top-2 w-5 h-5 rounded-full bg-clinic-card border border-clinic-border"></div>
                <div class="absolute -left-7 -top-2 w-5 h-5 rounded-full bg-clinic-card border border-clinic-border"></div>
            </div>

            <!-- Date, Time & Service Grid -->
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="bg-clinic-card p-2.5 rounded-2xl border border-clinic-border/60">
                    <span class="text-[9px] text-clinic-muted block font-bold">{{ __('mobile.booking.confirmation_modal.date_label') }}</span>
                    <div class="flex items-center gap-1.5 mt-1 font-black text-clinic-text text-xs">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">calendar_month</span>
                        <span id="confirmed-date">--</span>
                    </div>
                </div>

                <div class="bg-clinic-card p-2.5 rounded-2xl border border-clinic-border/60">
                    <span class="text-[9px] text-clinic-muted block font-bold">{{ __('mobile.booking.confirmation_modal.time_label') }}</span>
                    <div class="flex items-center gap-1.5 mt-1 font-black text-clinic-text text-xs">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                        <span id="confirmed-time" dir="ltr">--</span>
                    </div>
                </div>
            </div>

            <!-- Service & Price Row -->
            <div class="bg-clinic-card p-2.5 rounded-2xl border border-clinic-border/60 flex items-center justify-between">
                <div class="min-w-0">
                    <span class="text-[9px] text-clinic-muted block font-bold">{{ __('mobile.booking.confirmation_modal.service_type_label') }}</span>
                    <span id="confirmed-service-title" class="font-black text-clinic-text text-xs truncate">{{ __('mobile.booking.confirmation_modal.loading_text') }}</span>
                </div>
                <div class="text-end shrink-0">
                    <span class="text-[9px] text-clinic-muted block font-bold">{{ __('mobile.booking.confirmation_modal.fee_label') }}</span>
                    <span id="confirmed-service-price" class="font-black text-clinic-primary text-xs">--</span>
                </div>
            </div>
        </div>

        <!-- Success Action CTAs -->
        <div class="space-y-2.5 pt-4">
            <!-- Primary Action: Return Home -->
            <a href="/mobile/home" 
               class="w-full py-3.5 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover hover:opacity-95 text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">home</span>
                <span>{{ __('mobile.booking.confirmation_modal.back_home_btn') }}</span>
            </a>

            <!-- Secondary Action: View Doctor Profile -->
            <a href="/mobile/doctor-profile" 
               class="w-full py-3 bg-clinic-card hover:bg-clinic-primary hover:text-white text-clinic-primary border-2 border-clinic-primary/25 hover:border-clinic-primary font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-2xs active:scale-95 transition-all group cursor-pointer">
                <span class="material-symbols-outlined text-[18px] group-hover:scale-110 transition-transform">badge</span>
                <span>{{ __('mobile.booking.confirmation_modal.view_doctor_profile_btn') }}</span>
                <span class="material-symbols-outlined text-[16px] -me-0.5 ltr:rotate-180 group-hover:-translate-x-0.5 transition-transform">chevron_left</span>
            </a>
        </div>

    </div>
</div>
