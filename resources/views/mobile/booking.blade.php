<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>حجز موعد كشف - عيادة د. أحمد</x-slot:title>

    <!-- 1. Dedicated Reusable Inner Header -->
    <x-mobile.inner-header 
        title="حجز موعد كشف"
        subtitle="د. أحمد خليل • استشاري القلب"
        backUrl="/doctor-profile"
        :showHome="true"
    />

    <!-- 2. Main Booking Wizard Container -->
    <div class="p-4 space-y-6 pb-8" id="booking-wizard-wrapper">

        <!-- 🔹 Doctor Hero Spotlight Capsule -->
        <div id="doctor-hero-wrapper">
            <x-mobile.booking.doctor-mini-hero />
        </div>

        <!-- 🔹 Interactive Step Progress Indicator (1 -> 2 -> 3) -->
        <x-mobile.booking.step-indicator />

        <!-- 🔹 WIZARD STEP 1: Branch & Service Selection -->
        <div id="step-view-1" class="space-y-6 transition-all duration-300">
            <!-- Step 1: Branch Selection -->
            <x-mobile.booking.branch-selector 
                :branches="$branches" 
                :selectedBranchId="$selectedBranchId" 
            />

            <!-- Step 2: Service Selection -->
            <x-mobile.booking.service-selector 
                :services="$services" 
                :selectedServiceId="$selectedServiceId" 
            />
        </div>

        <!-- 🔹 WIZARD STEP 2: Date, Time & Patient Information -->
        <div id="step-view-2" class="space-y-6 hidden transition-all duration-300">
            <!-- Date Selector Strip -->
            <x-mobile.booking.date-picker 
                :upcomingDates="$upcomingDates" 
            />

            <!-- Time Slots Grid -->
            <x-mobile.booking.time-slots 
                :timeSlots="$timeSlots" 
            />

            <!-- Patient Details Form -->
            <x-mobile.booking.patient-form />
        </div>

        <!-- 🔹 WIZARD STEP 3: Review & Confirmation Summary -->
        <div id="step-view-3" class="space-y-6 hidden transition-all duration-300">
            <x-mobile.booking.review-card />
        </div>

    </div>

    <!-- 🔹 Dedicated Bottom Summary & Action Bar Slot -->
    <x-slot:footer>
        <x-mobile.booking.summary-bar />
    </x-slot:footer>

    <!-- 🔹 Scoped Bottom Sheet Modals (Digital Boarding Pass Confirmation) -->
    <x-slot:modals>
        <x-mobile.booking.confirmation-modal />
    </x-slot:modals>

    @push('scripts')
    @vite(['resources/js/mobile/pages/bookingPage.js'])
    @endpush
</x-mobile.layout>
