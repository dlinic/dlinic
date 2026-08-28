<x-mobile.layout :activeTab="'home'">
    <x-slot:title>عيادة د. أحمد - الرئيسية</x-slot:title>

    <!-- 1. Unified Dynamic Header -->
    <x-mobile.header />

    <!-- 2. Home Screen Content Scrollable Container -->
    <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
        <!-- 🔹 3. Patient Health Cockpit Card -->
        <x-mobile.home.patient-card />

        <!-- 🔹 4. Direct Clinical Services Grid -->
        <x-mobile.home.quick-actions />

        <!-- 🔹 5. Upcoming Appointment Spotlight -->
        <x-mobile.home.upcoming-appointment />

        <!-- 🔹 6. Daily Medical Tip Card -->
        <x-mobile.home.daily-tip />

        <!-- 🔹 7. Clinic Branches & Working Hours -->
        <x-mobile.home.clinic-branches />
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-mobile.layout>
