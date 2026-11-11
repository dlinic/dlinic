@props([
    'stats' => []
])

<div class="space-y-2 text-right">
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">medical_information</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">البيانات والسجلات الطبية</h3>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">الملف السريري</span>
    </div>

    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs overflow-hidden divide-y divide-clinic-border/60">
        <!-- 1. سجلي الطبي والتاريخ المرضي -->
        <a href="/mobile/profile/medical-history"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center shrink-0 border border-blue-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">medical_information</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">سجلي الطبي والتاريخ العلاجي</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">التشخيص، العمليات، والأمراض المزمنة</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <!-- 2. الروشتات وصرف الأدوية -->
        <a href="/mobile/profile/prescriptions"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">الروشتات وصرف الأدوية</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">الجرعات، المواعيد، وتكرار الروشتة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-mono">
                    {{ $stats['active_prescriptions'] ?? 0 }} مسجلة
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 3. التحاليل والأشعة الطبية -->
        <a href="/mobile/profile/lab-reports"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">science</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">التحاليل والأشعة المرفوعة</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">مختبرات التحاليل وتقارير الأشعة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 font-mono">
                    {{ $stats['lab_reports'] ?? 0 }} ملفات
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 4. التعليمات والإرشادات الطبية -->
        <a href="/mobile/profile/diet-instructions"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0 border border-teal-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">tips_and_updates</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">التعليمات والإرشادات الطبية</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">توصيات الطبيب وخطة المتابعة الشخصية</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <!-- 5. متابعة قياس الضغط والنبض والمؤشرات الحيوية -->
        <a href="/mobile/profile/blood-pressure"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">vital_signs</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">متابعة ضغط الدم والمؤشرات الحيوية</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">سجل القراءات اليومية، النبض والرسم البياني</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 font-mono">
                    {{ $stats['latest_blood_pressure'] ?? 'لا توجد قراءة' }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 6. طلب إعادة تكرار وصرف الروشتة -->
        <a href="/mobile/profile/refill-request"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">medication</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">طلب إعادة صرف وتكرار الروشتة</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">تجديد الأدوية واستلامها من صيدلية العيادة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                    صيدلية العيادة
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 7. ملفات أفراد العائلة والتابعين -->
        <a href="/mobile/profile/family-members"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">family_restroom</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">ملفات أفراد العائلة والتابعين</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">إدارة ومتابعة السجلات الصحية للأبناء والأسرة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-mono">
                    {{ $stats['family_members'] ?? 0 }} أفراد
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>
    </div>
</div>
