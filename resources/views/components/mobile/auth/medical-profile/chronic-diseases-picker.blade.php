{{--
    ==============================================================================
    🌟 Chronic Diseases Selector Grid Component
    ==============================================================================
--}}
<div class="space-y-2 text-right select-none">
    <label class="text-xs font-black text-clinic-text block">
        هل تعاني من أي من الحالات التالية؟ (اختر ما ينطبق)
    </label>

    <div class="grid grid-cols-2 gap-2">
        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-clinic-card border-2 border-clinic-primary/40 hover:border-clinic-primary cursor-pointer shadow-2xs transition-all">
            <input type="checkbox" name="conditions[]" value="hypertension" checked class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded-md border-clinic-border cursor-pointer">
            <span class="text-xs font-bold text-clinic-text">ارتفاع ضغط الدم</span>
        </label>

        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all">
            <input type="checkbox" name="conditions[]" value="diabetes" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded-md border-clinic-border cursor-pointer">
            <span class="text-xs font-bold text-clinic-text">مرض السكري</span>
        </label>

        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all">
            <input type="checkbox" name="conditions[]" value="cholesterol" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded-md border-clinic-border cursor-pointer">
            <span class="text-xs font-bold text-clinic-text">ارتفاع الكوليسترول</span>
        </label>

        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all">
            <input type="checkbox" name="conditions[]" value="coronary" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded-md border-clinic-border cursor-pointer">
            <span class="text-xs font-bold text-clinic-text">قصور الشرايين</span>
        </label>
    </div>
</div>
