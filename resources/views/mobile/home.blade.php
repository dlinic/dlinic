<x-mobile.layout :activeTab="'home'">
    <x-slot:title>عيادة د. أحمد - الرئيسية</x-slot:title>

    <!-- 🔹 1. الهيدر الموحد الفاخر -->
    <x-mobile.header />

    <!-- 🔹 2. محتوى الصفحة الرئيسية المنظم عبر المكوّنات (Modular Components) -->
    <div class="p-4 space-y-6">
        <!-- كارت ملف المريض الصحي الشخصي -->
        <x-mobile.home.patient-card />

        <!-- شبكة الخدمات السريعة -->
        <x-mobile.home.quick-actions />

        <!-- كارت الموعد القادم -->
        <x-mobile.home.upcoming-appointment />

        <!-- فيديوهات تعريفية بالعيادة -->
        <x-mobile.home.clinic-videos />

        <!-- نصيحة الطبيب لليوم -->
        <x-mobile.home.daily-tip />

        <!-- فروع ومواعيد العيادة -->
        <x-mobile.home.clinic-branches />
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-mobile.layout>
