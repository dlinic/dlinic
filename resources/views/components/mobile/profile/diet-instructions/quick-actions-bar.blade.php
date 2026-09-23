<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px] text-clinic-primary">print</span>
            <span class="text-xs font-black text-clinic-text">أدوات ومشاركة الخطة</span>
        </div>
        <span class="text-[9px] font-bold text-clinic-muted">نسخة إلكترونية موثقة</span>
    </div>

    <div class="grid grid-cols-2 gap-2.5">
        <button type="button"
                onclick="window.downloadPlanPdf && window.downloadPlanPdf()"
                class="h-10 bg-clinic-bg-subtle hover:bg-clinic-primary/10 hover:border-clinic-primary text-clinic-text hover:text-clinic-primary border border-clinic-border rounded-2xl text-xs font-bold transition-all flex items-center justify-center gap-1.5 active:scale-95 cursor-pointer">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">picture_as_pdf</span>
            <span>تحميل الخطة (PDF)</span>
        </button>

        <button type="button"
                onclick="window.sharePlanInstructions && window.sharePlanInstructions()"
                class="h-10 bg-clinic-bg-subtle hover:bg-clinic-primary/10 hover:border-clinic-primary text-clinic-text hover:text-clinic-primary border border-clinic-border rounded-2xl text-xs font-bold transition-all flex items-center justify-center gap-1.5 active:scale-95 cursor-pointer">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">share</span>
            <span>مشاركة مع المرافق</span>
        </button>
    </div>
</div>
