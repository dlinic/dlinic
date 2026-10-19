<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة منتجات المتجر - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="إدارة منتجات المتجر" subtitle="المخزون والأسعار والمبيعات" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['products'] as $prod)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between">
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-black text-clinic-text">{{ $prod['name'] }}</h4>
                            <div class="flex items-center gap-3 text-[9px] text-clinic-muted font-mono">
                                <span>المخزون: <strong class="text-clinic-text font-bold">{{ $prod['stock'] }}</strong></span>
                                <span>المبيعات: <strong class="text-clinic-primary font-bold">{{ $prod['sales'] }}</strong></span>
                            </div>
                        </div>

                        <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                            {{ $prod['price'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs cursor-pointer">
                إضافة منتج طبي جديد
            </button>
        </div>
    </div>
</x-mobile.layout>
