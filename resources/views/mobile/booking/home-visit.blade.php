<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>الزيارة المنزلية</x-slot:title>

    <div class="h-full flex flex-col overflow-hidden bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" backUrl="/mobile/booking" title="الزيارة المنزلية" subtitle="خدمة الكشف في المنزل" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 pb-28">
            <form method="POST" action="{{ $data['booking_url'] ?? '/mobile/booking' }}" class="space-y-4" id="home-visit-form">
                @csrf
                <div class="rounded-3xl border border-clinic-border bg-clinic-card p-5 text-right space-y-2">
                    <h2 class="text-sm font-black text-clinic-text">احجز زيارة منزلية</h2>
                    <p class="text-xs leading-6 text-clinic-muted">خدمة الكشف في المنزل مع فريق طبي مؤهل.</p>
                </div>
                <x-mobile.booking.home-visit.service-card
                    :fee="$data['fee'] ?? '1,200 ج.م'"
                    :duration="$data['duration'] ?? '45 - 60 دقيقة'"
                    :includes="$data['includes'] ?? []"
                />
                <x-mobile.booking.home-visit.timing-selector />
                <x-mobile.booking.home-visit.patient-form
                    :availableZones="$data['available_zones'] ?? []"
                    :defaultName="$data['patient_name'] ?? ''"
                    :defaultPhone="$data['patient_phone'] ?? ''"
                />
                <button type="submit" id="submit-home-visit-btn" class="w-full rounded-2xl bg-clinic-primary px-4 py-3 text-xs font-black text-white">إرسال طلب الكشف المنزلي</button>
            </form>
        </div>
    </div>
</x-mobile.layout>
