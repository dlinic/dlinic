{{--
    ==============================================================================
    📎 Attachment Picker Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="attachment-modal-wrapper"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="rtl">

    <!-- خلفية معتمة -->
    <div id="attachment-sheet-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()">
    </div>

    <!-- نافذة البوتوم شيت المحتواة بالكامل داخل إطار الهاتف وتغطي البار السفلي عند الفتح -->
    <div id="attachment-sheet"
         class="relative w-full max-h-[85%] bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-7 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-4">
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()"></div>

        <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">attach_file</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">إرفاق مستند أو تقرير طبي</h4>
            </div>
        <button type="button"
                onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()"
                class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>

    <!-- شبكة خيارات الإرفاق -->
    <div class="grid grid-cols-3 gap-3 mb-3">
        <!-- 1. تحليل طبي -->
        <button type="button"
                onclick="window.sendSampleAttachment && window.sendSampleAttachment('Lab_Lipid_Profile_2026.pdf', '2.4 MB')"
                class="flex flex-col items-center gap-2 p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border hover:border-clinic-primary/30 transition-all cursor-pointer group active:scale-95">
            <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-[20px]">science</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-text">تقرير تحليل</span>
        </button>

        <!-- 2. صورة أشعة -->
        <button type="button"
                onclick="window.sendSampleAttachment && window.sendSampleAttachment('Cardiac_Echo_Scan_2026.jpg', '4.1 MB')"
                class="flex flex-col items-center gap-2 p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border hover:border-clinic-primary/30 transition-all cursor-pointer group active:scale-95">
            <div class="w-10 h-10 rounded-xl bg-purple-500/15 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-[20px]">radiology</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-text">صورة أشعة</span>
        </button>

        <!-- 3. التقاط بالكاميرا -->
        <button type="button"
                onclick="window.sendSampleAttachment && window.sendSampleAttachment('Prescription_Photo_Oct.jpg', '1.8 MB')"
                class="flex flex-col items-center gap-2 p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border hover:border-clinic-primary/30 transition-all cursor-pointer group active:scale-95">
            <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-[20px]">photo_camera</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-text">صورة علاج</span>
        </button>
    </div>

    <!-- تنبيه التشفير والأمان -->
    <div class="flex items-center gap-2 p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-400 text-[10px] font-medium">
        <span class="material-symbols-outlined text-[16px] shrink-0">verified_user</span>
        <span>كافة الملفات مشفرة طبياً ومتوافقة مع معايير HIPAA للخصوصية.</span>
    </div>
</div>
</div>
