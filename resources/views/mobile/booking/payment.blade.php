<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>سداد وحجز الموعد - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative bg-clinic-bg overflow-hidden" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى لا يتحرك أبداً) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/booking"
                title="سداد وحجز الموعد"
                subtitle="اختر طريقة الدفع المناسبة"
                :showMenu="true"
                :showThemeToggle="true"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree (القسم الأوسط فقط الذي يتحرك مع الاسكرول) -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 text-right">
            <!-- 🌟 2.1 ملخص الموعد والخدمة وتفاصيل الفاتورة -->
            <x-mobile.booking.payment.summary-card
                :appointment="$data['appointment']"
                :pricing="$data['pricing']"
            />

            <!-- 🌟 2.2 اختيار طريقة السداد -->
            <x-mobile.booking.payment.methods-selector
                :methods="$data['payment_methods']"
                :selectedMethodId="'card'"
            />
        </div>

        <!-- 🔹 3. Fixed Bottom Action Bar Component (ثابت بالأسفل فوق شريط التنقل السفلي) -->
        <div class="shrink-0 z-30 p-3.5 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/60 shadow-lg">
            <x-mobile.booking.payment.action-button
                :total="$data['pricing']['total']"
                :url="route('mobile.booking.success')"
                buttonId="submit-payment-btn"
            />
        </div>
    </div>
</x-mobile.layout>
