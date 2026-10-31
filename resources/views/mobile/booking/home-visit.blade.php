<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>الزيارة المنزلية</x-slot:title>

    <div class="h-full flex flex-col overflow-hidden bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" backUrl="/mobile/booking" title="الزيارة المنزلية" subtitle="خدمة الكشف في المنزل" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 pb-28">
            <div class="rounded-3xl border border-clinic-border bg-clinic-card p-6 text-center space-y-3">
                <span class="material-symbols-outlined text-4xl text-clinic-primary">home_health</span>
                <h2 class="text-sm font-black text-clinic-text">احجز زيارة منزلية</h2>
                <p class="text-xs leading-6 text-clinic-muted">اختر الفرع والخدمة والموعد، ثم أضف عنوان الزيارة لإرسال طلبك إلى العيادة.</p>
                @if (!empty($data['clinic_name']))
                    <p class="text-[11px] text-clinic-muted">{{ $data['clinic_name'] }}</p>
                @endif
                @if (!empty($data['booking_url']))
                    <a href="{{ $data['booking_url'] }}" class="inline-flex rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-black text-white">اختيار موعد الزيارة</a>
                @elseif (!empty($data['clinic_phone']))
                    <a href="tel:{{ $data['clinic_phone'] }}" class="inline-flex rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-black text-white">اتصل بالعيادة</a>
                @endif
            </div>
        </div>
    </div>
</x-mobile.layout>
