<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>حجز موعد كشف - {{ $clinicName }}</x-slot:title>

    <!-- 1. Unified Fixed Header Component -->
    <x-mobile.header 
        :showBack="true" 
        backUrl="/mobile/doctor-profile" 
        title="حجز موعد كشف" 
        subtitle="{{ $doctorName }} • {{ $clinicName }}" 
        :showMenu="true"
        :showThemeToggle="false"
    />

    <!-- 2. Main Booking Wizard Container (3 مراحل للحجز) -->
    <div class="p-4 space-y-4 pb-32 text-right" id="booking-wizard-wrapper">

        <!-- 🔹 Interactive Step Progress Indicator (1 -> 2 -> 3) -->
        <x-mobile.booking.step-indicator />

        <!-- 🔹 WIZARD STEP 1: Branch & Service Selection (المرحلة 1: الخدمة والفرع) -->
        <div id="step-view-1" class="space-y-4 transition-all duration-300">
            <!-- 1. Branch Selection -->
            <x-mobile.booking.branch-selector 
                :branches="$branches" 
                :selectedBranchId="$selectedBranchId" 
            />

            <!-- 2. Service Selection -->
            <x-mobile.booking.service-selector 
                :services="$services" 
                :selectedServiceId="$selectedServiceId" 
            />
        </div>

        <!-- 🔹 WIZARD STEP 2: Date, Time & Patient Information (المرحلة 2: الموعد والتاريخ وبيانات المريض) -->
        <div id="step-view-2" class="space-y-4 hidden transition-all duration-300">
            <!-- 1. Date Selector Strip -->
            <x-mobile.booking.date-picker 
                :upcomingDates="$upcomingDates" 
                :selectedDate="$selectedDate"
            />

            <!-- 2. Time Slots Grid -->
            <x-mobile.booking.time-slots 
                :timeSlots="$timeSlots" 
            />

            <!-- 3. Patient Details Form -->
            <x-mobile.booking.patient-form 
                :defaultName="$defaultName ?? ''"
                :defaultPhone="$defaultPhone ?? ''"
            />
        </div>

        <!-- 🔹 WIZARD STEP 3: Review & Confirmation Summary (المرحلة 3: مراجعة وتأكيد الحجز) -->
        <div id="step-view-3" class="space-y-4 hidden transition-all duration-300">
            <!-- 1. Review Card -->
            <x-mobile.booking.review-card 
                :defaultName="$defaultName ?? ''"
                :defaultPhone="$defaultPhone ?? ''"
            />

            <!-- 2. Attendance & Booking Guarantee Card -->
            <x-mobile.booking.guidelines-card />
        </div>

    </div>

    <!-- 🔹 Dedicated Bottom Summary & Action Bar Slot -->
    <x-slot:footer>
        <x-mobile.booking.summary-bar />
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
