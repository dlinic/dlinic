<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>طلب كشف وزيارة منزلية - عيادة {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component -->
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/booking"
            title="طلب الكشف المنزلي"
            subtitle="زيارة طبية متكاملة في راحة منزلك"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            <!-- 🌟 2.1 Service Inclusions & Pricing Card Component -->
            <x-mobile.booking.home-visit.service-card
                :fee="$data['fee']"
                :duration="$data['duration']"
                :includes="$data['includes']"
            />

            <!-- 🌟 2.2 Booking Form -->
            <form id="home-visit-form" action="{{ route('mobile.booking.payment') }}" method="GET" class="space-y-4">
                <!-- Preferred Timing Selector Component -->
                <x-mobile.booking.home-visit.timing-selector/>

                <!-- Patient Details, Zone Selector & Address Form Component -->
                <x-mobile.booking.home-visit.patient-form
                    :availableZones="$data['available_zones']"
                    :defaultName="'محمد صابر إبراهيم'"
                    :defaultPhone="'01012345678'"
                    :defaultAddress="'المعادي الجديدة - شارع النصر، عمارة 14، الدور الثالث، شقة 7'"
                />
            </form>
        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar Component (Auth Aligned) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="home-visit-form"
            buttonId="submit-home-visit-btn"
            btnText="متابعة لتأكيد وحجز الزيارة"
            btnIcon="arrow_back"
            securityText="بياناتك وموقعك مشفرة بالكامل وتُشارك حصراً مع الفريق الطبي المعالج"
        />
    </div>
</x-mobile.layout>
