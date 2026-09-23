<!-- 🌟 مودال رفع تقرير طبي أو تحليل جديد -->
<div id="lab-upload-modal" class="hidden absolute inset-0 z-[90] flex items-end justify-center" dir="rtl">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" 
         onclick="window.closeLabUploadModal && window.closeLabUploadModal()"></div>

    <!-- نافذة المودال -->
    <div class="relative w-full max-w-sm bg-clinic-card rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right z-10 transition-all transform select-none">
        
        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">رفع تقرير أو تحليل طبي</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">مستند PDF أو صورة فحص عالية الجودة</p>
                </div>
            </div>
            <button type="button" 
                    onclick="window.closeLabUploadModal && window.closeLabUploadModal()"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- منطقة اختيار الملف -->
        <div class="space-y-3">
            <label class="block p-4 rounded-2xl border-2 border-dashed border-clinic-border hover:border-clinic-primary/50 bg-clinic-bg-subtle/50 text-center cursor-pointer transition-colors group">
                <input type="file" accept="image/*,.pdf" class="hidden" id="lab-file-input" onchange="window.handleLabFileSelected && window.handleLabFileSelected(this)" />
                <div class="space-y-1.5 flex flex-col items-center">
                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[22px]">cloud_upload</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text block">اختر مستند PDF أو صورة التحليل</span>
                    <span class="text-[10px] text-clinic-muted block font-medium">PDF, JPG, PNG حتى 15 ميجابايت</span>
                </div>
            </label>

            <!-- معاينة الملف المختار -->
            <div id="lab-upload-preview-box" class="hidden p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="material-symbols-outlined text-clinic-primary text-[20px]">description</span>
                    <span id="lab-upload-filename" class="text-xs font-bold text-clinic-text truncate font-mono"></span>
                </div>
                <button type="button" onclick="window.resetLabUploadFile && window.resetLabUploadFile()" class="text-red-500 hover:text-red-600">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <!-- اسم الفحص / المعمل -->
            <div class="space-y-1">
                <label for="lab-title-input" class="text-[10px] font-bold text-clinic-muted block">نوع أو مسمى الفحص:</label>
                <input type="text" 
                       id="lab-title-input" 
                       placeholder="مثال: تحليل صورة دم كاملة (CBC)"
                       class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-right" />
            </div>

            <!-- تصنيف الفحص -->
            <div class="space-y-1">
                <label for="lab-type-select" class="text-[10px] font-bold text-clinic-muted block">تصنيف التقرير:</label>
                <select id="lab-type-select" class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-right">
                    <option value="تحاليل دم">تحاليل دم ومعامل</option>
                    <option value="أشعة وموجات">أشعة وموجات صوتية</option>
                    <option value="رسم قلب">تخطيط ورسم قلب</option>
                    <option value="أخرى">تقارير ومستندات أخرى</option>
                </select>
            </div>
        </div>

        <!-- زر الإرسال -->
        <div class="pt-2 border-t border-clinic-border/60">
            <button type="button" 
                    onclick="window.submitLabReport && window.submitLabReport()"
                    class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>تأكيد الحفظ في الملف الطبي</span>
            </button>
        </div>
    </div>
</div>
