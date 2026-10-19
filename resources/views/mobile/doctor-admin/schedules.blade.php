<x-mobile.layout :activeTab="'home'">
    <x-slot:title>مواعيد العمل والفروع - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="مواعيد العمل والفروع" subtitle="إدارة أيام وساعات الكشف" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-3">
                @foreach ($data['branches'] as $branch)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-black text-clinic-text">{{ $branch['branch'] }}</h4>
                            <span class="text-[9px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-0.5 rounded-full">
                                {{ $branch['slots_per_day'] }} كشف / يوم
                            </span>
                        </div>

                        <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 text-[11px] text-clinic-muted font-medium">
                            <span class="block text-clinic-text font-bold">{{ $branch['days'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                تعديل فترات العمل
            </button>
        </div>
    </div>
</x-mobile.layout>
