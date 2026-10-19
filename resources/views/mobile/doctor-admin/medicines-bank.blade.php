<x-mobile.layout :activeTab="'home'">
    <x-slot:title>بنك الأدوية والجرعات - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="بنك الأدوية المعتمدة" subtitle="إدارة الأدوية والجرعات الدوائية" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['medicines'] as $med)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-1">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-mono font-black text-clinic-primary">{{ $med['name'] }}</h4>
                            <span class="text-[9px] text-clinic-muted font-bold">{{ $med['category'] }}</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted font-mono font-medium block">التركيزات: {{ $med['forms'] }}</span>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs cursor-pointer">
                إضافة دواء جديد للبنك
            </button>
        </div>
    </div>
</x-mobile.layout>
