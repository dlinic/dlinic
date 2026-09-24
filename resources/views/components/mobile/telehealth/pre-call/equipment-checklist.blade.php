@props([
    'checklist' => [],
])

<div class="space-y-3 text-right">
    <!-- عنوان القسم مع زر إعادة الفحص التفاعلي -->
    <div class="flex items-center justify-between px-1">
        <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">tune</span>
            <span>حالة التجهيزات الفنية</span>
        </h5>

        <button type="button" 
                id="btn-recheck-equipment" 
                class="px-2.5 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/30 text-[10px] font-bold flex items-center gap-1 transition-all active:scale-95 cursor-pointer shadow-2xs">
            <span id="recheck-spinner-icon" class="material-symbols-outlined text-[13px] transition-transform duration-700">sync</span>
            <span>إعادة الفحص</span>
        </button>
    </div>

    <!-- عناصر قائمة الفحص الذاتي -->
    <div class="space-y-2" id="pre-call-checklist-container">
        
        <!-- 1. الكاميرا -->
        <div id="checklist-item-cam" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between transition-all hover:border-clinic-primary/30">
            <div class="flex items-center gap-3">
                <div id="cam-status-badge" class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]">videocam</span>
                </div>
                <div>
                    <h6 class="text-xs font-black text-clinic-text">الكاميرا وجودة الصورة</h6>
                    <span id="cam-status-desc" class="text-[10px] text-clinic-muted font-medium">جاهز ومتصل بدقة 1080p HD</span>
                </div>
            </div>

            <span id="cam-status-icon" class="material-symbols-outlined text-[20px] text-emerald-500">check_circle</span>
        </div>

        <!-- 2. الميكروفون -->
        <div id="checklist-item-mic" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between transition-all hover:border-clinic-primary/30">
            <div class="flex items-center gap-3">
                <div id="mic-status-badge" class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]">mic</span>
                </div>
                <div>
                    <h6 class="text-xs font-black text-clinic-text">الميكروفون ونقاء الصوت</h6>
                    <span id="mic-status-desc" class="text-[10px] text-clinic-muted font-medium">تم التقاط الصوت بوضوح تام</span>
                </div>
            </div>

            <span id="mic-status-icon" class="material-symbols-outlined text-[20px] text-emerald-500">check_circle</span>
        </div>

        <!-- 3. سرعة الإنترنت -->
        <div id="checklist-item-wifi" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between transition-all hover:border-clinic-primary/30">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]">wifi</span>
                </div>
                <div>
                    <h6 class="text-xs font-black text-clinic-text">سرعة واستقرار الإنترنت</h6>
                    <span class="text-[10px] text-clinic-muted font-medium">اتصال ممتاز (35 Mbps • زمن استجابة 14ms)</span>
                </div>
            </div>

            <span class="material-symbols-outlined text-[20px] text-emerald-500">check_circle</span>
        </div>

        <!-- 4. هدوء وإضاءة المكان -->
        <div id="checklist-item-env" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between transition-all hover:border-clinic-primary/30">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]">wb_sunny</span>
                </div>
                <div>
                    <h6 class="text-xs font-black text-clinic-text">إضاءة الغرفة وهدوء المكان</h6>
                    <span class="text-[10px] text-clinic-muted font-medium">مستوى الإضاءة والهدوء مثالي للفحص الطبي</span>
                </div>
            </div>

            <span class="material-symbols-outlined text-[20px] text-emerald-500">check_circle</span>
        </div>

    </div>

    <!-- بطاقة التوجيهات الطبية لجودة الاستشارة -->
    <div class="bg-clinic-primary-soft/40 border border-clinic-primary/20 rounded-2xl p-3 flex items-start gap-2.5">
        <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">tips_and_updates</span>
        <p class="text-[10px] text-clinic-text/80 leading-relaxed font-medium">
            <span class="font-black text-clinic-primary">إرشادات هامة:</span> يُفضل ارتداء سماعات الأذن والجلوس في مكان بإضاءة واجهة أمامية للحصول على أدق تقييم بصري وسماعي مع الطبيب.
        </p>
    </div>

</div>
