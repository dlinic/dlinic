<!-- 🌟 مودال تصوير ورفع روشتة جديدة -->
<div id="prescription-upload-modal" class="hidden absolute inset-0 z-[90] flex items-end justify-center">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" 
         onclick="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"></div>

    <!-- نافذة المودال المنبثقة -->
    <div class="relative w-full max-w-sm bg-clinic-card rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right z-10 transition-all transform select-none">
        
        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">رفع روشتة جديدة</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">تصوير أو اختيار صورة من الهاتف</p>
                </div>
            </div>
            <button type="button" 
                    onclick="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- خيارات الرفع -->
        <div class="space-y-2.5">
            <label class="block p-4 rounded-2xl border-2 border-dashed border-clinic-border hover:border-clinic-primary/50 bg-clinic-bg-subtle/50 text-center cursor-pointer transition-colors group">
                <input type="file" accept="image/*" capture="environment" class="hidden" id="prescription-file-input" onchange="window.handlePrescriptionFileSelected && window.handlePrescriptionFileSelected(this)" />
                <div class="space-y-1.5 flex flex-col items-center">
                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[22px]">add_a_photo</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text block">التقط صورة الروشتة أو اختر من الاستوديو</span>
                    <span class="text-[10px] text-clinic-muted block font-medium">يدعم صور JPG, PNG حتى 10 ميجابايت</span>
                </div>
            </label>

            <!-- معاينة الصورة عند الاختيار -->
            <div id="rx-upload-preview-box" class="hidden relative rounded-xl overflow-hidden border border-clinic-border h-28 bg-slate-900">
                <img id="rx-upload-preview-img" src="" alt="معاينة" class="w-full h-full object-cover" />
                <button type="button" 
                        onclick="window.resetPrescriptionFile && window.resetPrescriptionFile()"
                        class="absolute top-2 left-2 w-6 h-6 rounded-full bg-red-600 text-white flex items-center justify-center shadow-xs">
                    <span class="material-symbols-outlined text-[14px]">delete</span>
                </button>
            </div>

            <!-- ملاحظة اختيارية -->
            <div>
                <label for="rx-note-input" class="text-[10px] font-bold text-clinic-muted block mb-1">ملاحظة للطبيب / الصيدلي (اختياري):</label>
                <input type="text" 
                       id="rx-note-input"
                       placeholder="مثال: روشتة كشف خارجي لأدوية الضغط"
                       class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-right" />
            </div>
        </div>

        <!-- أزرار الإجراء -->
        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-clinic-border/60">
            <button type="button" 
                    id="rx-submit-upload-btn"
                    onclick="window.submitPrescriptionUpload && window.submitPrescriptionUpload()"
                    class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">cloud_upload</span>
                <span>تأكيد وحفظ</span>
            </button>
            <button type="button" 
                    onclick="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"
                    class="bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-muted text-xs font-bold py-2.5 rounded-xl transition-colors cursor-pointer">
                إلغاء
            </button>
        </div>

    </div>
</div>
