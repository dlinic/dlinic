<x-mobile.layout :activeTab="'home'">
    <x-slot:title>بروفايل د. أحمد خليل - استشاري أمراض القلب</x-slot:title>

    <!-- 1. Unified Fixed Header Component -->
    <x-mobile.header 
        :showBack="true" 
        backUrl="/mobile/home" 
        title="عيادة د. أحمد خليل" 
        subtitle="استشاري أمراض القلب والأوعية الدموية والقسطرة" 
    />

    <!-- 2. Main Scrollable Content Container Matching Original Pure Pattern -->
    <div class="p-4 space-y-6 pb-20 text-right select-none">
        
        <!-- 🔹 Hero Doctor Spotlight Card -->
        <x-mobile.doctor.hero-card />

        <!-- 🔹 Doctor Biography Card -->
        <x-mobile.doctor.bio-card />

        <!-- 🔹 Specialized Medical Services List -->
        <x-mobile.doctor.services-list />

        <!-- 🔹 Detailed Clinic Branches & Working Hours List -->
        <x-mobile.doctor.branches-list />

        <!-- 🔹 Direct Contact Channels (Social Media) -->
        <x-mobile.doctor.social-channels />

    </div>

    <!-- 3. Scoped Bottom Sheet Modals (Services & In-App GPS Map) -->
    <x-slot:modals>
        <x-mobile.doctor.service-modal />
        <x-mobile.doctor.branch-map-modal />
    </x-slot:modals>

    @push('scripts')
    @vite(['resources/js/mobile/pages/doctorProfilePage.js'])
    @endpush
</x-mobile.layout>
