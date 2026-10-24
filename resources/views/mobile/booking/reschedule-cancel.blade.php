<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تعديل أو إلغاء الموعد</x-slot:title>

    @php
        $appointment = $data['appointment'] ?? [];
        $hasAppointment = !empty($appointment['raw_id']);
    @endphp

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                backUrl="/mobile/appointments" 
                title="تعديل أو إلغاء الموعد" 
                subtitle="إدارة وتغيير تفاصيل الحجز" 
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right" id="reschedule-cancel-container">
            
            @if (!$hasAppointment)
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">event_busy</span>
                    <h3 class="text-base font-black text-clinic-text">لا يوجد موعد محدد</h3>
                    <p class="text-xs leading-6 text-clinic-muted">لا يمكن تعديل أو إلغاء موعد قبل فتح موعد مرتبط بحسابك.</p>
                    <a href="{{ route('mobile.appointments') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">العودة إلى مواعيدي</a>
                </div>
            @else
                <!-- 🌟 2.1 كارت ملخص الموعد الحالي -->
                <x-mobile.booking.reschedule-cancel.summary-card
                    :doctorName="$appointment['doctor_name'] ?? 'غير محدد'"
                    :service="$appointment['service'] ?? 'غير محدد'"
                    :bookingCode="$appointment['id'] ?? ''"
                    :date="$appointment['date'] ?? 'غير محدد'"
                    :time="$appointment['time'] ?? '--'"
                />

                <!-- 🌟 2.2 كارت ضمان وسياسة الإلغاء وإعادة الجدولة -->
                <x-mobile.booking.reschedule-cancel.policy-card
                    :policy="$data['policy'] ?? 'سياسة الإلغاء وإعادة الجدولة غير متاحة حالياً.'"
                />

                <!-- 🌟 2.3 أزرار الإجراء ومودال التأكيد التفاعلي -->
                <x-mobile.booking.reschedule-cancel.action-buttons
                    :rescheduleUrl="route('mobile.booking', ['reschedule_id' => $appointment['raw_id'], 'branch_id' => $appointment['branch_id'] ?? null])"
                    :bookingCode="$appointment['id'] ?? ''"
                    :appointmentId="$appointment['raw_id']"
                />
            @endif

        </div>
    </div>
</x-mobile.layout>
