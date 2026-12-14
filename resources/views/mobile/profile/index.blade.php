<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.index_title', ['doctor' => $profile['active_doctor']['name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

        <!-- 1. Top Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/home"
                :title="__('mobile.profile.index_header_title')"
                :subtitle="__('mobile.profile.index_subtitle', ['file' => $profile['file_number'] ?? __('mobile.profile.not_available')])"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 2. Scrollable Content Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-start" id="profile-content-container">

            <!-- 1. Top Profile Hero Card -->
            <x-mobile.profile.hero-card :patient="$profile"/>

            <!-- 2. Quick Patient Stats Summary Cards -->
            <x-mobile.profile.quick-stats :stats="$profile['quick_stats'] ?? []"/>

            <!-- Family members (only for a real app account, not a profile the family manages) -->
            <x-mobile.profile.family-entry/>

            <!-- 3. Medical Records & Archives -->
            <x-mobile.profile.medical-records-group :stats="$profile['stats'] ?? []"/>

            <!-- 4. Account & App Settings -->
            <x-mobile.profile.app-settings-group :stats="$profile['stats'] ?? []"/>

            <!-- 5. Clinic & Support -->
            <x-mobile.profile.clinic-support-group/>

            <!-- 6. Logout Action Button -->
            <x-mobile.profile.logout-button/>

            <!-- 7. Delete my account -->
            <x-mobile.profile.delete-account/>

        </div>

    </div>

    <x-slot:modals>
        <x-mobile.profile.delete-account-sheet/>
    </x-slot:modals>
</x-mobile.layout>
