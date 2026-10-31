<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>فحص تجهيزات الاتصال</x-slot:title>
    <div class="h-full flex flex-col bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" :backUrl="route('mobile.telehealth.chat')" title="فحص تجهيزات الاتصال" subtitle="التحقق قبل المكالمة" :showMenu="false" :showThemeToggle="false" />
        <div class="flex-1 p-5 flex items-center justify-center">
            <div class="w-full bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-3">
                <span class="material-symbols-outlined text-4xl text-clinic-muted">videocam_off</span>
                <h2 class="text-sm font-black text-clinic-text">لا يوجد موعد اتصال جاهز للفحص</h2>
                <p class="text-xs text-clinic-muted">لم يتم إجراء اختبار للكاميرا أو الميكروفون. افتح هذه الشاشة عند توفر موعد اتصال.</p>
                <a href="{{ route('mobile.telehealth.chat') }}" class="inline-flex bg-clinic-primary text-white text-xs font-black px-4 py-2.5 rounded-xl">العودة للمحادثة</a>
            </div>
        </div>
    </div>
</x-mobile.layout>
