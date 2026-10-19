<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تعديل أو إلغاء الموعد - عيادة د. أحمد خليل</x-slot:title>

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
            
            <!-- 🌟 2.1 كارت ملخص الموعد الحالي -->
            <x-mobile.booking.reschedule-cancel.summary-card
                :doctorName="$data['appointment']['doctor_name'] ?? 'د. أحمد خليل'"
                :service="$data['appointment']['service'] ?? 'كشف استشاري قلب وقسطرة'"
                :bookingCode="$data['appointment']['id'] ?? 'APT-2026-908'"
                :date="$data['appointment']['date'] ?? 'الخميس 19 أكتوبر 2026'"
                :time="$data['appointment']['time'] ?? '04:30 م'"
            />

            <!-- 🌟 2.2 كارت ضمان وسياسة الإلغاء وإعادة الجدولة -->
            <x-mobile.booking.reschedule-cancel.policy-card
                :policy="$data['policy'] ?? 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف.'"
            />

            <!-- 🌟 2.3 أزرار الإجراء ومودال التأكيد التفاعلي -->
            <x-mobile.booking.reschedule-cancel.action-buttons
                :rescheduleUrl="route('mobile.booking', ['reschedule_id' => $data['appointment']['raw_id'] ?? 1, 'branch_id' => $data['appointment']['branch_id'] ?? 1])"
                :bookingCode="$data['appointment']['id'] ?? 'APT-2026-908'"
                :appointmentId="$data['appointment']['raw_id'] ?? 1"
            />

        </div>
    </div>
</x-mobile.layout>
