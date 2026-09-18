<x-dlinic.layout :activeTab="'home'">
    <x-slot:title>Dlinic - الرعاية الصحية أسهل وأقرب إليك</x-slot:title>

    <!-- 1. Minimal Header: Greeting & Patient Name + Notifications -->
    <x-dlinic.header />

    <!-- 2. Main Scrollable Container -->
    <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-4 py-2 space-y-4 pb-24 text-right">
        
        <!-- 🔹 3. Search Bar -->
        <x-dlinic.home.search-bar />

        <!-- 🔹 4. Patient Health Summary Card (Vitals, Active File #8472, Status, Prescriptions CTA) -->
        <x-dlinic.home.patient-card />

        <!-- 🔹 5. Quick Services Row (كشف عيادة، استشارة فيديو، روشتاتي، فحوصات، المزيد) -->
        <x-dlinic.home.specialties-row />

        <!-- 🔹 6. Direct Clinical Services Grid (Services + Store + Smart Waitlist) -->
        <x-dlinic.home.services-grid />

        <!-- 🔹 7. Online Consultation Hero Banner (Dlinic Gradient + Doctor) -->
        <x-dlinic.home.consultation-banner />

        <!-- 🔹 8. Upcoming Appointment Spotlight Card (19 Oct - Maadi - QR Ticket) -->
        <x-dlinic.home.upcoming-appointment />

        <!-- 🔹 9. Daily Medical Tip Card (Dr. Ahmed Khalil) -->
        <x-dlinic.home.daily-tip />

        <!-- 🔹 10. Clinic Branches & Working Hours (Maadi & Tagamoa) -->
        <x-dlinic.home.clinic-branches />

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-dlinic.layout>
