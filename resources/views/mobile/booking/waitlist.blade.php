<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>قائمة الانتظار الذكية - عيادة {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                title="قائمة الانتظار الذكية"
                subtitle="احجز دورك في حال إلغاء أي موعد شاغر"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right" id="waitlist-container">

            <!-- 🌟 2.1 كارت حالة الانتظار وترتيب المريض -->
            <x-mobile.booking.waitlist.status-card
                :doctorName="$data['doctor_name'] ?? 'طبيب العيادة المعالج'"
                :requestedDate="$data['requested_date'] ?? 'الأحد 22 أكتوبر 2026'"
                :waitlistPosition="$data['waitlist_position'] ?? 2"
                :status="$data['status'] ?? 'على قائمة الانتظار الذكية'"
            />

            <!-- 🌟 2.2 كارت كيف تعمل قائمة الانتظار وسياسة التنبيه -->
            <x-mobile.booking.waitlist.info-card
                :alertPolicy="$data['alert_policy'] ?? 'سيتم إشعارك فوراً عبر الـ SMS وواتساب في حال اعتذار أي مريض أو توفر موعد شاغر.'"
            />

            <!-- 🌟 2.3 زر وإجراء إلغاء التسجيل في قائمة الانتظار مع المودال -->
            <x-mobile.booking.waitlist.action-footer
                :waitlistPosition="$data['waitlist_position'] ?? 2"
                :cancelUrl="'/mobile/appointments'"
            />

        </div>
    </div>
</x-mobile.layout>
