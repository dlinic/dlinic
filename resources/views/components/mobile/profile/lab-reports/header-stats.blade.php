@props([
    'totalFiles' => 5,
    'recentCount' => 2,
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
                    إجمالي <span class="font-bold text-purple-600 dark:text-purple-400 font-mono">{{ $totalFiles }}</span> مستندات وفحوصات مرفوعة
                </p>
            </div>
        </div>
    </div>

    <!-- أزرار الإجراء السريع -->
    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-clinic-border/60">
        <button type="button" 
                id="btn-upload-lab-report"
                onclick="window.openLabUploadModal && window.openLabUploadModal()"
                class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-[11px] font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">upload_file</span>
            <span>رفع تقرير / تحليل</span>
        </button>

        <button type="button" 
                onclick="window.openDoctorLabRequestModal && window.openDoctorLabRequestModal()"
                class="bg-clinic-primary-soft hover:bg-clinic-primary/20 active:scale-[0.98] text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">assignment</span>
            <span>طلبات الطبيب للتحاليل</span>
        </button>
    </div>
</div>
