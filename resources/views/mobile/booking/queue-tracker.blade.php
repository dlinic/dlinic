<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>شاشة الطابور اللحظي - {{ $data['doctor_name'] ?? 'غير محدد' }}</x-slot:title>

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
            @if(empty($data['appointment_id']))
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">queue</span>
                    <h3 class="text-base font-black text-clinic-text">لا يوجد موعد مرتبط بهذا الحساب</h3>
                    <p class="text-xs leading-6 text-clinic-muted">سجّل الدخول وافتح موعداً مؤكداً لعرض حالة الطابور.</p>
                    <a href="{{ route('mobile.appointments') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">العودة إلى مواعيدي</a>
                </div>
            @else

            <!-- 🌟 2.1 كارت رقم الطابور الحي والعد التنازلي -->
            <x-mobile.booking.queue-tracker.hero-turn-card
                :currentTurn="$data['current_turn']"
                :myTurn="$data['my_turn']"
                :remainingPatients="$data['remaining_patients'] ?? 0"
                :estimatedWaitTime="$data['estimated_wait_time']"
            />

            <!-- 🌟 2.2 كارت مكان الكشف وتواجد الطبيب -->
            <x-mobile.booking.queue-tracker.room-info-card
                :clinicRoom="$data['clinic_room']"
                :doctorStatus="$data['doctor_status']"
                :doctorName="$data['doctor_name'] ?? 'غير محدد'"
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
                :appointmentId="$data['id'] ?? $data['appointment_id']"
                :bookingCode="$data['booking_id']"
            />

            @endif
        </div>
    </div>
</x-mobile.layout>
