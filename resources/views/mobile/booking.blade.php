<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ $clinicName ? __('mobile.booking.page_title_with_clinic', ['clinic' => $clinicName]) : __('mobile.booking.page_title') }}</x-slot:title>

    <!-- 1. Unified Fixed Header Component -->
    <x-mobile.header 
        :showBack="true" 
        :backUrl="request('return_url') ?: route('mobile.doctor-profile', array_filter(['clinic_id' => $clinic->id, 'doctor_id' => $effectiveDoctorId ?? $doctor?->id]))" 
        :title="__('mobile.booking.header_title')" 
        :subtitle="collect([$doctorName, $clinicName])->filter()->implode(' • ')"
        :showMenu="true"
        :showThemeToggle="false"
    />

    <!-- 2. Main Booking Wizard Container -->
    <div class="p-4 space-y-4 pb-32 text-start" id="booking-wizard-wrapper" data-has-step1="{{ $hasStep1 ? 'true' : 'false' }}" data-visit-type="{{ $visitType ?? 'in_clinic' }}" data-reschedule-id="{{ $rescheduleAppointment?->id ?? '' }}" data-reschedule-date="{{ $rescheduleDate ?? '' }}" data-reschedule-time="{{ $rescheduleTime ?? '' }}" data-reschedule-branch="{{ $rescheduleAppointment?->branch_id ?? '' }}">

        <!-- 🔹 Hidden Auto-Selected Data (when branch or service is single/omitted from UI) -->
        @if (! $hasMultipleBranches && ! empty($branches))
            <div id="selected-branch-auto" 
                 class="hidden"
                 data-branch-id="{{ $branches[0]['id'] }}"
                 data-branch-name="{{ $branches[0]['name'] }}"
                 data-branch-address="{{ $branches[0]['address'] }}">
            </div>
        @endif

        @if (! $hasMultipleServices && ! empty($services))
            <div id="selected-service-auto" 
                 class="hidden"
                 data-service-id="{{ $services[0]['id'] }}"
                 data-service-title="{{ $services[0]['title'] }}"
                 data-service-price="{{ $services[0]['price'] }}"
                 data-service-price-formatted="{{ $services[0]['price_formatted'] }}"
                 data-service-description="{{ $services[0]['description'] ?? '' }}">
            </div>
        @endif

        <div id="booking-initial-followup-fee" class="hidden" data-fee="{{ $initialFollowupFee ?? '' }}"></div>

        <!-- 🔹 Interactive Step Progress Indicator (Adapts dynamically to 2 or 3 steps) -->
        <x-mobile.booking.step-indicator :hasStep1="$hasStep1" />

        @if ($hasStep1)
            <!-- 🔹 WIZARD STEP 1: Branch & Service Selection (المرحلة 1: الخدمة والفرع ونوع الكشف) -->
            <div id="step-view-1" class="space-y-4 transition-all duration-300">
                @if ($hasVideoEnabled)
                    <!-- اختيار طريقة الكشف: حضوري بالعيادة أم أونلاين فيديو -->
                    <x-mobile.booking.consultation-type 
                        :selectedType="$visitType"
                        :hasVideoEnabled="$hasVideoEnabled"
                        :videoFee="$videoFee"
                        :clinicFee="$services[0]['price'] ?? null"
                        :mainBranchName="(!empty($branches) && isset($branches[0]['name'])) ? $branches[0]['name'] : __('mobile.common.clinic_label')"
                    />
                @endif

                @if ($hasMultipleBranches)
                    <!-- 1. Branch Selection (يظهر فقط إذا كان هناك أكثر من فرع) -->
                    <x-mobile.booking.branch-selector 
                        :branches="$branches" 
                        :selectedBranchId="$selectedBranchId" 
                    />
                @endif

                @if ($hasMultipleServices)
                    <!-- 2. Service Selection (يظهر فقط إذا كان هناك أكثر من خدمة) -->
                    <x-mobile.booking.service-selector 
                        :services="$services" 
                        :selectedServiceId="$selectedServiceId" 
                    />
                @endif
            </div>
        @endif

        <!-- 🔹 WIZARD STEP 2: Date, Time & Patient Information (المرحلة 2: الموعد والتاريخ وبيانات المريض) -->
        <div id="step-view-2" class="space-y-4 {{ $hasStep1 ? 'hidden' : '' }} transition-all duration-300">
            <!-- 1. Date Selector Strip -->
            <x-mobile.booking.date-picker 
                :upcomingDates="$upcomingDates" 
                :selectedDate="$selectedDate"
            />

            <!-- 2. Time Slots Grid or Working Hours (حسب نظام العيادة: مواعيد أو أسبقية الحضور) -->
            <x-mobile.booking.time-slots
                :timeSlots="$timeSlots"
                :selectedSlotId="$selectedSlotId ?? ''"
            />

            <!-- 3. Patient Details Form -->
            <x-mobile.booking.patient-form 
                :defaultName="$defaultName ?? ''"
                :defaultPhone="$defaultPhone ?? ''"
                :familyMembers="$familyMembers ?? []"
            />

            <!-- 🔹 Step 2 Prev Action Button (Only if returning to Step 1 is available) -->
            @if ($hasStep1)
                <div class="pt-2">
                    <button type="button"
                            id="step-2-prev-btn"
                            class="booking-prev-step-btn w-full py-3.5 px-5 bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border text-clinic-text font-bold text-xs rounded-2xl flex items-center justify-center active:scale-[0.98] transition-all cursor-pointer">
                        <span>{{ __('mobile.booking.back_to_branch_service') }}</span>
                    </button>
                </div>
            @endif
        </div>

        <!-- 🔹 WIZARD STEP 3: Review & Confirmation Summary (المرحلة 3: مراجعة وتأكيد الحجز) -->
        <div id="step-view-3" class="space-y-4 hidden transition-all duration-300">
            <!-- 1. Review Card -->
            <x-mobile.booking.review-card 
                :defaultName="$defaultName ?? ''"
                :defaultPhone="$defaultPhone ?? ''"
                :price="$services[0]['price'] ?? null"
                :hasOnlinePayments="$hasOnlinePayments ?? false"
            />

            <!-- 2. Attendance & Booking Guarantee Card -->
            <x-mobile.booking.guidelines-card :guidelines="$bookingGuidelines ?? []" />
        </div>

    </div>

    <!-- 🔹 Dedicated Bottom Summary & Action Bar Slot -->
    <x-slot:footer>
        <x-mobile.booking.summary-bar :price="$services[0]['price'] ?? null" />
    </x-slot:footer>

    <!-- 🔹 Scoped Bottom Sheet Modals (Digital Boarding Pass Confirmation) -->
    <x-slot:modals>
        <x-mobile.booking.confirmation-modal 
            :doctorName="$doctorName" 
            :clinicName="$clinicName" 
        />
    </x-slot:modals>

    @push('scripts')
    @vite(['resources/js/mobile/pages/bookingPage.js'])
    @endpush
</x-mobile.layout>
