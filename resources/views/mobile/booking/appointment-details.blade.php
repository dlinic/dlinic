<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تذكرة الكشف والباركود - {{ $data['doctor_name'] }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                title="تذكرة الكشف والباركود"
                subtitle="بيانات الحجز ورمز تسجيل الحضور"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-right" id="appointment-details-container">
            <!-- 🌟 2.1 كارت التذكرة الرقمية الفاخرة والباركود QR -->
            <x-mobile.booking.appointment-details.ticket-pass
                :bookingId="$data['booking_id']"
                :status="$data['status']"
                :statusKey="$data['status_key'] ?? 'confirmed'"
                :doctorName="$data['doctor_name']"
                :doctorSpecialty="$data['doctor_specialty']"
                :avatar="$data['avatar']"
                :service="$data['service']"
                :patientName="$data['patient_name']"
                :patientPhone="$data['patient_phone']"
                :date="$data['date']"
                :time="$data['time']"
                :fee="$data['fee']"
                :paidStatus="$data['paid_status']"
                :qrCode="$data['qr_code']"
            />

            <!-- 🌟 2.2 كارت بيانات الفرع وخريطة الوصول -->
            <x-mobile.booking.appointment-details.branch-card
                :branchName="$data['branch_name']"
                :branchAddress="$data['branch_address']"
                :branchPhone="$data['branch_phone'] ?? '19XXX'"
                :mapUrl="$data['map_url']"
            />

            @php
                $videoCall = $data['video_call'] ?? [];
                $videoCallUrl = $videoCall['call_url'] ?? null;
                $videoCallReady = $videoCallUrl
                    && in_array($data['status_key'] ?? null, ['confirmed', 'rescheduled'], true)
                    && ($videoCall['call_status'] ?? null) === 'confirmed'
                    && !in_array(($videoCall['status'] ?? null), ['ended', 'missed'], true);
            @endphp
            @if ($videoCallReady)
                <a href="{{ $videoCallUrl }}" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-black py-3 rounded-2xl shadow-sm transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">video_call</span>
                    <span>ابدأ الكشف أونلاين</span>
                </a>
            @endif

            <!-- 🌟 2.3 كارت إرشادات التحضير للكشف الطبي -->
            <x-mobile.booking.appointment-details.instructions-card
                :instructions="$data['instructions'] ?? []"
            />

            <!-- 🌟 2.4 أزرار التحكم وإدارة الموعد (طابور حي، إعادة جدولة، إلغاء) -->
            <x-mobile.booking.appointment-details.action-footer
                :appointmentId="$data['id'] ?? $data['appointment_id'] ?? 1"
                :bookingId="$data['booking_id']"
                :statusKey="$data['status_key'] ?? 'confirmed'"
            />
        </div>

        <!-- 🌟 2.5 النافذة السفلية المنبثقة لتأكيد الإلغاء (Bottom Sheet Modal) -->
        <x-mobile.booking.appointment-details.cancel-modal
            :appointmentId="$data['id'] ?? $data['appointment_id'] ?? 1"
            :bookingId="$data['booking_id']"
        />
    </div>
</x-mobile.layout>
