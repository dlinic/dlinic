<x-mobile.layout :activeTab="'home'">
    <x-slot:title>كوبونات الخصم والعروض - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="كوبونات الخصم والعروض" subtitle="إدارة العروض الترويجية والخصومات" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['coupons'] as $cpn)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                        <div class="space-y-0.5">
                            <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg border border-clinic-primary/20 inline-block">{{ $cpn['code'] }}</span>
                            <h5 class="text-xs font-black text-clinic-text mt-1">{{ $cpn['discount'] }}</h5>
                            <span class="text-[9px] text-clinic-muted font-medium block">تم الاستخدام: {{ $cpn['used'] }}</span>
                        </div>
                        <span class="text-[9px] font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                            {{ $cpn['status'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs cursor-pointer">
                إنشاء كوبون خصم جديد
            </button>
        </div>
    </div>
</x-mobile.layout>
