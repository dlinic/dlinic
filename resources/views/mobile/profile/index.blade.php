<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>حسابي والملف الطبي - عيادة {{ $profile['active_doctor']['name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">

        <!-- 🔹 1. Top Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/home"
                title="حسابي والملف الطبي"
                :subtitle="'الملف الموحد • رقم ' . ($profile['file_number'] ?? 'غير متاح')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Scrollable Content Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right" id="profile-content-container">

            <!-- 1. Top Profile Hero Card -->
            <x-mobile.profile.hero-card :patient="$profile"/>

            <!-- 2. Quick Patient Stats Summary Cards -->
            <x-mobile.profile.quick-stats :stats="$profile['quick_stats'] ?? []"/>

            <!-- 3. Medical Records & Archives -->
            <x-mobile.profile.medical-records-group :stats="$profile['stats'] ?? []"/>

            <!-- 4. Account & App Settings -->
            <x-mobile.profile.app-settings-group :stats="$profile['stats'] ?? []"/>

            <!-- 5. Clinic & Support -->
            <x-mobile.profile.clinic-support-group/>

            <!-- 6. Logout Action Button -->
            <x-mobile.profile.logout-button/>

        </div>

    </div>
</x-mobile.layout>
