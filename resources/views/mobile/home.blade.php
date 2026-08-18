<x-mobile.layout :activeTab="'home'">
    <x-slot:title>عيادة د. أحمد - الرئيسية</x-slot:title>

    <!-- 1. Unified Dynamic Header -->
    <x-mobile.header />

    <!-- 2. Home Screen Content Grid -->
    <div class="p-4 space-y-6">
        <!-- Patient Health Cockpit Card -->
        <x-mobile.home.patient-card />

        <!-- Quick Clinic Actions Grid -->
        <x-mobile.home.quick-actions />

        <!-- Upcoming Appointment Spotlight -->
        <x-mobile.home.upcoming-appointment />

        <!-- Clinic Video Stories -->
        <x-mobile.home.clinic-videos />

        <!-- Daily Medical Tip Card -->
        <x-mobile.home.daily-tip />

        <!-- Clinic Branches & Schedule -->
        <x-mobile.home.clinic-branches />
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-mobile.layout>
