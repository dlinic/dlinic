<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>تم تأكيد الحجز بنجاح - {{ $data['doctor_name'] ?? 'عيادة د. سارة أحمد حسن' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative bg-clinic-bg overflow-hidden" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع بروفايل الطبيب) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="false"
                title="تأكيد الحجز"
                subtitle="تم اعتماد موعدك الطبي بنجاح"
                :showMenu="false"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 pt-2 space-y-3 pb-36 text-center">
            <!-- 🌟 2.1 شارة الاحتفال وتأكيد الحجز -->
            <x-mobile.booking.success.celebration-header
                :bookingId="$data['booking_id']"
            />

            <!-- 🌟 2.2 كارت تذكرة الكشف والباركود QR المعتمد -->
            <x-mobile.booking.success.ticket-card
                :doctorName="$data['doctor_name']"
                :service="$data['service']"
                :date="$data['date']"
                :time="$data['time']"
                :branch="$data['branch']"
                :paymentMethod="$data['payment_method']"
                :qrCode="$data['qr_code_sample']"
            />

            <!-- 🌟 2.3 أزرار الإجراءات (عرض التفاصيل، التقويم، الرئيسية) -->
            <x-mobile.booking.success.action-buttons
                :appointmentId="$data['appointment_id'] ?? request('appointment_id')"
                :bookingId="$data['booking_id']"
                :doctorName="$data['doctor_name']"
                :service="$data['service']"
                :branch="$data['branch']"
                :rawDate="$data['raw_date'] ?? '2026-10-19'"
                :rawTime="$data['raw_time'] ?? '16:30:00'"
            />
        </div>
    </div>
</x-mobile.layout>

