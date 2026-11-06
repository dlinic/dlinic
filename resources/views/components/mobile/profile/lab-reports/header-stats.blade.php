@props([
    'totalFiles' => 0,
    'recentCount' => 0,
])

<!-- 🌟 شريط إحصائي علوي مع زر رفع تقرير جديد -->
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-colors text-right" dir="rtl">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">science</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">ملفات التحاليل والفحوصات</h3>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">
                    إجمالي <span class="font-bold text-purple-600 dark:text-purple-400 font-mono">{{ $totalFiles }}</span> تقرير مسجل
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-clinic-border/60">
        <button type="button" onclick="window.openLabUploadModal && window.openLabUploadModal()" class="rounded-xl bg-clinic-primary px-3 py-2.5 text-[10px] font-black text-white">
            <span class="material-symbols-outlined align-middle text-[15px]">upload_file</span>
            رفع تقرير / تحليل
        </button>
        <button type="button" onclick="window.openDoctorLabRequestsModal && window.openDoctorLabRequestsModal()" class="rounded-xl border border-clinic-primary/30 bg-clinic-primary-soft px-3 py-2.5 text-[10px] font-black text-clinic-primary">
            <span class="material-symbols-outlined align-middle text-[15px]">assignment</span>
            طلبات الطبيب للتحاليل
        </button>
    </div>

</div>
