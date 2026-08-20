<x-mobile.layout :activeTab="''">
    <x-slot:title>بروفايل د. أحمد - استشاري أمراض القلب</x-slot:title>

    <!-- 1. Unified Mobile Header matching Home Screen -->
    <x-mobile.header />

    <!-- 2. Main Scrollable Container matching Home Screen Spacing -->
    <div class="p-4 space-y-6 pb-12">
        
        <!-- 🔹 Hero Doctor Spotlight Card -->
        <x-mobile.doctor.hero-card />

        <!-- 🔹 Doctor Biography Card -->
        <x-mobile.doctor.bio-card />

        <!-- 🔹 Specialized Services List -->
        <x-mobile.doctor.services-list />

        <!-- 🔹 Detailed Clinic Branches List -->
        <x-mobile.doctor.branches-list />

        <!-- 🔹 Direct Contact Channels (Social Media) -->
        <x-mobile.doctor.social-channels />

    </div>

    <!-- 🔹 Scoped Bottom Sheet Modals (Constrained strictly inside phone frame) -->
    <x-slot:modals>
        <x-mobile.doctor.service-modal />
        <x-mobile.doctor.branch-map-modal />
    </x-slot:modals>

    @push('scripts')
    @vite(['resources/js/mobile/pages/doctorProfilePage.js'])
    @endpush
</x-mobile.layout>
