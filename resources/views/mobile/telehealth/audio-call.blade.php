<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>المكالمة الصوتية الطبية</x-slot:title>
    <div class="h-full flex flex-col bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" :backUrl="route('mobile.telehealth.chat')" title="المكالمة الصوتية" subtitle="الاتصال بالعيادة" :showMenu="false" :showThemeToggle="false" />
        <div class="flex-1 p-5 flex items-center justify-center">
            <div class="w-full bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-3">
                <span class="material-symbols-outlined text-4xl text-clinic-muted">call_end</span>
                <h2 class="text-sm font-black text-clinic-text">لا توجد مكالمة صوتية نشطة</h2>
                <p class="text-xs text-clinic-muted">تبدأ المكالمة من موعد مؤكد بعد تفعيل خدمة الاتصال.</p>
                <a href="{{ route('mobile.telehealth.chat') }}" class="inline-flex bg-clinic-primary text-white text-xs font-black px-4 py-2.5 rounded-xl">العودة للمحادثة</a>
            </div>
        </div>
    </div>
</x-mobile.layout>
