<x-mobile.layout :activeTab="'home'">
    <x-slot:title>سجل الأمان والعمليات (Audit Logs) - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="سجل الأنشطة والأمان" subtitle="سجل العمليات والوصول للنظام" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            @foreach ($data['logs'] as $log)
                <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-clinic-text">{{ $log['user'] }}</span>
                        <span class="text-[9px] text-clinic-muted font-mono">{{ $log['time'] }}</span>
                    </div>
                    <p class="text-[11px] text-clinic-muted font-medium">{{ $log['action'] }}</p>
                    <span class="text-[9px] text-clinic-muted font-mono block text-left">IP: {{ $log['ip'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</x-mobile.layout>
