<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة الطاقم والمساعدين - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="إدارة طاقم العمل" subtitle="السكرتارية والتمريض والمساعدين" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="space-y-2.5">
                @foreach ($data['staff'] as $member)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                        <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shrink-0" />
                        <div class="flex-1 min-w-0">
                            <h4 class="text-xs font-black text-clinic-text truncate">{{ $member['name'] }}</h4>
                            <span class="text-[10px] text-clinic-muted font-medium block">{{ $member['role'] }}</span>
                            <span class="text-[9px] font-mono text-clinic-primary block mt-0.5">{{ $member['phone'] }}</span>
                        </div>
                        <span class="text-[9px] font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                            {{ $member['status'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
                <span>إضافة فرد جديد لطاقم العيادة</span>
            </button>
        </div>
    </div>
</x-mobile.layout>
