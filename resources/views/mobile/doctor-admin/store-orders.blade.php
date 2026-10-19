<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة طلبات المتجر - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="إدارة وشحن الطلبات" subtitle="طلبات المستلزمات الطبية الواردة" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['orders'] as $ord)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <span class="text-xs font-mono font-black text-clinic-primary">{{ $ord['id'] }}</span>
                            <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                {{ $ord['status'] }}
                            </span>
                        </div>

                        <div class="text-xs space-y-0.5">
                            <h5 class="font-black text-clinic-text">العميل: {{ $ord['customer'] }}</h5>
                            <p class="text-[10px] text-clinic-muted font-medium">{{ $ord['items'] }}</p>
                        </div>

                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between">
                            <span class="text-xs font-mono font-black text-clinic-text">{{ $ord['total'] }}</span>
                            <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-black px-3 py-1.5 rounded-xl transition-all">
                                تحديث حالة الشحنة
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-mobile.layout>
