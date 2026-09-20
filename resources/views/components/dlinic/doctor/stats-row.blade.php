@props([
    'experience' => '15+ سنة',
    'branchesCount' => '2 فرع',
    'degree' => 'البورد الأمريكي',
])

<div class="px-5 py-2.5 bg-clinic-card">
    <div class="grid grid-cols-3 gap-2.5">
        <!-- 1. Experience (Blue Icon) -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-3 text-center border border-clinic-border flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-clinic-primary-soft/40 transition-all">
            <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">medical_services</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-clinic-text block">الخبرة الطبية</span>
                <span class="text-xs font-bold text-clinic-muted font-mono block">{{ $experience }}</span>
            </div>
        </div>

        <!-- 2. Branches Count (Teal Icon) -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-3 text-center border border-clinic-border flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-clinic-accent-soft/40 transition-all">
            <div class="w-8 h-8 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-clinic-text block">فروع العيادة</span>
                <span class="text-xs font-bold text-clinic-muted block">{{ $branchesCount }}</span>
            </div>
        </div>

        <!-- 3. Qualifications (Amber Icon) -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-3 text-center border border-clinic-border flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-clinic-warning-light/50 transition-all">
            <div class="w-8 h-8 rounded-xl bg-clinic-warning-light dark:bg-clinic-warning/15 text-clinic-warning flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">workspace_premium</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-clinic-text block">الدرجة العلمية</span>
                <span class="text-xs font-bold text-clinic-muted block">{{ $degree }}</span>
            </div>
        </div>
    </div>
</div>
