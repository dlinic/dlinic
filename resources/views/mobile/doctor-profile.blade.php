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
    <div class="flex flex-col min-h-full">
        <div class="p-4 space-y-4 pb-8 text-right select-none flex-1">

            <!-- 🔹 Hero Doctor Spotlight Card -->
            <x-mobile.doctor.hero-card/>

            <!-- 🔹 Doctor Biography Card -->
            <x-mobile.doctor.bio-card/>

            <!-- 🔹 Specialized Medical Services List -->
            <x-mobile.doctor.services-list/>

            <!-- 🔹 Detailed Clinic Branches & Working Hours List -->
            <x-mobile.doctor.branches-list/>

            <!-- 🔹 Direct Contact Channels (Social Media) -->
            <x-mobile.doctor.social-channels/>

        </div>

        <!-- 🔹 7. الزر السفلي الثابت لحجز الموعد (Sticky Action Bar) -->
        <div
            class="sticky bottom-0 z-30 w-full bg-clinic-card border-t border-clinic-border/80 shadow-[0_-4px_20px_rgba(0,0,0,0.06)] p-3 flex flex-col gap-1 flex-shrink-0 select-none">
            <a href="/mobile/booking"
               class="w-full bg-gradient-to-r from-clinic-primary to-blue-600 hover:from-clinic-primary-hover hover:to-blue-700 text-white text-xs font-black py-3 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                <span>حجز موعد كشف أو استشارة</span>
            </a>
            <p class="text-[9px] text-clinic-muted text-center font-medium">أقرب موعد متاح: <span class="font-bold text-clinic-primary">غداً 09:00 ص</span></p>
        </div>
    </div>

    <!-- 3. Scoped Bottom Sheet Modals (Services & In-App GPS Map) -->
    <x-slot:modals>
        <x-mobile.doctor.service-modal/>
        <x-mobile.doctor.branch-map-modal/>
    </x-slot:modals>

    @push('scripts')
        @vite(['resources/js/mobile/pages/doctorProfilePage.js'])
    @endpush
</x-mobile.layout>
