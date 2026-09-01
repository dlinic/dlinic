@props([
    'stats' => []
])

<!-- 🌟 3 Separate Patient Summary Cards (Icon Top -> Number Below -> Label) -->
<div class="grid grid-cols-3 gap-2.5 text-center">
    
    <!-- 1. الكشوفات والزيارات -->
    <a href="{{ route('mobile.appointments') }}" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-110 transition-transform">
            <span class="material-symbols-outlined text-[18px]">calendar_month</span>
        </div>
        <div class="space-y-0.5">
            <span class="text-base font-black text-clinic-text font-mono block leading-none">4</span>
            <span class="text-[11px] font-black text-clinic-text block">الكشوفات</span>
            <span class="text-[9px] text-clinic-muted font-medium block">زيارات مكتملة</span>
        </div>
    </a>

    <!-- 2. الروشتات وصرف الأدوية -->
    <a href="/mobile/profile/prescriptions" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center group-hover:scale-110 transition-transform">
            <span class="material-symbols-outlined text-[18px]">prescriptions</span>
        </div>
        <div class="space-y-0.5">
            <span class="text-base font-black text-clinic-text font-mono block leading-none">3</span>
            <span class="text-[11px] font-black text-clinic-text block">الروشتات</span>
            <span class="text-[9px] text-clinic-muted font-medium block">أدوية نشطة</span>
        </div>
    </a>

    <!-- 3. التقارير والمستندات -->
    <a href="/mobile/profile/lab-reports" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
        <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center group-hover:scale-110 transition-transform">
            <span class="material-symbols-outlined text-[18px]">description</span>
        </div>
        <div class="space-y-0.5">
            <span class="text-base font-black text-clinic-text font-mono block leading-none">5</span>
            <span class="text-[11px] font-black text-clinic-text block">التقارير</span>
            <span class="text-[9px] text-clinic-muted font-medium block">ملفات وأشعة</span>
        </div>
    </a>

</div>
