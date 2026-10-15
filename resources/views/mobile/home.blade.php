<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ $clinic?->name ?? 'الرئيسية' }}</x-slot:title>

    <!-- 1. Unified Dynamic Header -->
    <x-mobile.header />

    <!-- 2. Home Screen Content Scrollable Container -->
    <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
        <!-- 🔹 3. Patient Health Cockpit Card -->
        <x-mobile.home.patient-card 
            :patientName="$patient?->name ?? 'مريضنا العزيز'" 
            :patientId="'#' . ($patient?->id ?? '8472')" 
        />

        <!-- 🔹 4. Direct Clinical Services Grid -->
        <x-mobile.home.quick-actions :doctorName="$clinic?->doctor_name ?: ($clinic?->name ?? 'العيادة')" />

        <!-- 🔹 5. Upcoming Appointment Spotlight -->
        @if ($upcomingAppointment)
            <x-mobile.home.upcoming-appointment 
                :doctorName="$clinic?->doctor_name ?: 'العيادة'"
                :upcomingMonth="$upcomingAppointment['month']"
                :upcomingDate="$upcomingAppointment['date']"
                :upcomingType="$upcomingAppointment['type']"
                :upcomingDoctor="$upcomingAppointment['doctor']"
                :upcomingTime="$upcomingAppointment['time']"
                :upcomingBranch="$upcomingAppointment['branch']"
                :status="$upcomingAppointment['status']"
                :upcomingPrep="$upcomingAppointment['prep']"
            />
        @endif

        <!-- 🔹 6. Daily Medical Tip Card -->
        <x-mobile.home.daily-tip />

        <!-- 🔹 7. Clinic Branches & Working Hours -->
        <x-mobile.home.clinic-branches 
            :doctorName="$clinic?->doctor_name ?: ($clinic?->name ?? 'العيادة')" 
            :branches="$branches"
        />
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-mobile.layout>
