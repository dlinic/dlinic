<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تسعير الخدمات الطبية - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="تسعير الخدمات والكشوفات" subtitle="إدارة أسعار الخدمات الطبية" :showMenu="true" :showThemeToggle="true" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['services'] as $srv)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between">
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-black text-clinic-text">{{ $srv['name'] }}</h4>
                            <span class="text-[9px] text-clinic-muted font-medium font-mono">{{ $srv['duration'] }}</span>
                        </div>
                        <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                            {{ $srv['price'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs cursor-pointer">
                إضافة خدمة طبية جديدة
            </button>
        </div>
    </div>
</x-mobile.layout>
