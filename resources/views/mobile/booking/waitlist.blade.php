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
            @if ($data['registered'] ?? false)
                <x-mobile.booking.waitlist.status-card
                    :doctorName="$data['doctor_name'] ?? 'غير محدد'"
                    :requestedDate="$data['requested_date'] ?? 'غير محدد'"
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :status="$data['status'] ?? 'مسجل'"
                />
                <x-mobile.booking.waitlist.action-footer
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :cancelUrl="'/mobile/appointments'"
                />
            @else
                <div class="bg-clinic-card rounded-3xl border border-clinic-border p-6 text-center space-y-2">
                    <span class="material-symbols-outlined text-3xl text-clinic-muted">event_busy</span>
                    <h3 class="text-sm font-black text-clinic-text">لا يوجد تسجيل انتظار</h3>
                    <p class="text-xs text-clinic-muted">إذا سجّلت في قائمة الانتظار ستظهر تفاصيلها هنا.</p>
                </div>
            @endif

            <!-- 🌟 2.2 كارت كيف تعمل قائمة الانتظار وسياسة التنبيه -->
            <x-mobile.booking.waitlist.info-card :alertPolicy="$data['alert_policy'] ?? 'لا توجد معلومات انتظار مسجلة.'" />

        </div>
    </div>
</x-mobile.layout>
