<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>ملفات أفراد العائلة - عيادة د. أحمد</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="ملفات أفراد العائلة" 
            subtitle="إدارة وحجز ملفات التابعين والأبناء" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <!-- 1. زر إضافة فرد جديد -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black text-clinic-text">أفراد العائلة المسجلين</h3>
                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">لديك <span class="font-bold text-clinic-primary font-mono">{{ count($data['members'] ?? []) }}</span> أفراد مضافين لملفك</p>
                </div>
                <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-3.5 py-2.5 rounded-xl shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer active:scale-95">
                    <span class="material-symbols-outlined text-[16px]">person_add</span>
                    <span>إضافة فرد</span>
                </button>
            </div>

            <!-- 2. بطاقات أفراد العائلة -->
            <div class="space-y-3">
                @foreach ($data['members'] ?? [] as $member)
                    <x-mobile.profile.family-member-card :member="$member" />
                @endforeach
            </div>
        </div>
    </div>
</x-mobile.layout>
