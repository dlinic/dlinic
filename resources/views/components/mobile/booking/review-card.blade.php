@props([
    'defaultName' => '',
    'defaultPhone' => '',
])

{{-- 
    ==============================================================================
    🌟 Step 3: Booking Review & Confirmation Card Component
    Full-width, high-legibility pre-confirmation summary with zero truncation.
    ==============================================================================
--}}
<section class="space-y-4" id="step-3-container">
    <div class="flex items-center justify-between">
        <x-mobile.section-title 
            :title="__('mobile.booking.review_card.title')" 
            icon="fact_check" 
        />
        <span class="text-[10px] font-black text-clinic-primary bg-clinic-primary-soft/50 px-2.5 py-1 rounded-xl border border-clinic-primary/25">
            {{ __('mobile.booking.review_card.final_step') }}
        </span>
    </div>

    <!-- Review Summary Ticket Card -->
    <div class="bg-clinic-card border-2 border-clinic-border rounded-3xl p-4 space-y-4 shadow-sm relative overflow-hidden">
        
        <!-- Header Note -->
        <div class="flex items-center gap-2.5 pb-3 border-b border-clinic-border/70">
            <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
            <div class="min-w-0">
                <h4 class="text-xs font-black text-clinic-text leading-tight">{{ __('mobile.booking.review_card.summary_heading') }}</h4>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ __('mobile.booking.review_card.summary_subheading') }}</p>
            </div>
        </div>

        <!-- Full-Width Detail Rows (No Text Truncation) -->
        <div class="space-y-3">
            
            <!-- 1. Branch Detail Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.booking.review_card.branch_label') }}</span>
                    <span id="review-branch-name" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">{{ __('mobile.booking.review_card.default_branch_name') }}</span>
                    <span id="review-branch-address" class="text-[11px] text-clinic-muted font-medium block mt-1 leading-relaxed">{{ __('mobile.booking.review_card.default_branch_address') }}</span>
                </div>
            </div>

            <!-- 2. Service Detail Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">medical_services</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.booking.review_card.service_label') }}</span>
                    <span id="review-service-title" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">{{ __('mobile.booking.review_card.default_service_title') }}</span>
                    <span class="text-[11px] text-clinic-muted font-medium block mt-1 leading-relaxed">{{ __('mobile.booking.review_card.default_service_desc') }}</span>
                </div>
            </div>

            <!-- 3. Date & Time Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.booking.review_card.datetime_label') }}</span>
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span id="review-date" class="text-xs font-black text-clinic-text bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border">{{ __('mobile.booking.review_card.default_date') }}</span>
                        <span id="review-time" class="text-xs font-black text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg border border-clinic-primary/30" dir="ltr">{{ __('mobile.booking.review_card.default_time') }}</span>
                    </div>
                </div>
            </div>

            <!-- 4. Patient Information Row -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">badge</span>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.booking.review_card.patient_contact_label') }}</span>
                    <span id="review-patient-name" class="text-xs font-black text-clinic-text block mt-0.5 leading-snug">{{ !empty($defaultName) ? $defaultName : __('mobile.booking.review_card.default_patient_name') }}</span>
                    <span id="review-patient-phone" class="text-[11px] font-black text-clinic-muted font-mono block mt-1" dir="ltr">{{ !empty($defaultPhone) ? $defaultPhone : '--' }}</span>
                </div>
            </div>

        </div>

        <!-- Perforated Line Effect -->
        <div class="relative py-1">
            <div class="border-t-2 border-dashed border-clinic-border"></div>
            <div class="absolute -right-6 -top-2.5 w-5 h-5 rounded-full bg-clinic-bg border border-clinic-border"></div>
            <div class="absolute -left-6 -top-2.5 w-5 h-5 rounded-full bg-clinic-bg border border-clinic-border"></div>
        </div>

        <!-- Payment & Fees Summary -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/80">
            <div>
                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.booking.review_card.payment_method_label') }}</span>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-black block mt-0.5">{{ __('mobile.booking.review_card.pay_at_clinic') }}</span>
            </div>
            <div class="text-end">
                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.booking.review_card.total_fees_label') }}</span>
                <div class="flex items-baseline gap-1 mt-0.5">
                    <span id="review-price-value" class="text-lg font-black text-clinic-primary leading-none">450</span>
                    <span class="text-[11px] font-black text-clinic-primary">{{ __('mobile.booking.summary_bar.currency_egp') }}</span>
                </div>
            </div>
        </div>

        <!-- Edit / Back to Step 2 Button -->
        <button type="button" 
                id="edit-booking-details-btn"
                class="w-full py-2.5 bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary font-bold text-xs rounded-2xl flex items-center justify-center gap-1.5 border border-clinic-border transition-colors cursor-pointer active:scale-98">
            <span class="material-symbols-outlined text-[16px]">edit</span>
            <span>{{ __('mobile.booking.review_card.edit_booking_btn') }}</span>
        </button>

    </div>
</section>
