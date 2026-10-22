<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>شاشة الطابور اللحظي - {{ $data['doctor_name'] ?? 'د. سارة أحمد حسن' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                title="شاشة الطابور اللحظي"
                subtitle="متابعة دورك الحي في استراحة العيادة"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-right" id="queue-tracker-container">

            <!-- 🌟 2.1 كارت رقم الطابور الحي والعد التنازلي -->
            <x-mobile.booking.queue-tracker.hero-turn-card
                :currentTurn="$data['current_turn']"
                :myTurn="$data['my_turn']"
                :remainingPatients="$data['remaining_patients'] ?? 2"
                :estimatedWaitTime="$data['estimated_wait_time']"
            />

            <!-- 🌟 2.2 كارت مكان الكشف وتواجد الطبيب -->
            <x-mobile.booking.queue-tracker.room-info-card
                :clinicRoom="$data['clinic_room']"
                :doctorStatus="$data['doctor_status']"
                :doctorName="$data['doctor_name'] ?? 'د. سارة أحمد حسن'"
            />

            <!-- 🌟 2.3 بانر التنبيه الذكي والاهتزاز الصوتي -->
            <x-mobile.booking.queue-tracker.notification-banner
                :myTurn="$data['my_turn']"
            />

            <!-- 🌟 2.4 سجل الحالات المباشرة في الطابور اليوم -->
            <x-mobile.booking.queue-tracker.live-timeline
                :recentHistory="$data['recent_history'] ?? []"
                :myTurn="$data['my_turn']"
                :currentTurn="$data['current_turn']"
            />

            <!-- 🌟 2.5 أزرار الإجراءات والتحديث والاتصال بالاستقبال -->
            <x-mobile.booking.queue-tracker.action-footer
                :appointmentId="$data['id'] ?? $data['appointment_id'] ?? 1"
                :bookingCode="$data['booking_id'] ?? 'APT-2026-908'"
            />

        </div>
    </div>
</x-mobile.layout>
