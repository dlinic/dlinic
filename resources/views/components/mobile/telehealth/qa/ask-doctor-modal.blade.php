@props([
    'doctorName' => 'د. أحمد خليل',
    'categories' => [],
])

<div id="ask-doctor-modal-wrapper" class="hidden absolute inset-0 z-[90] flex items-end justify-center select-none" dir="rtl">
    <!-- خلفية الشاشة المعتمة داخل إطار الهاتف فقط -->
    <div id="ask-modal-backdrop" class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-300 opacity-0 cursor-pointer"></div>

    <!-- بطاقة المودال السفلية (Bottom Sheet) مقيدة بعرض الهاتف ومحاذاة القاع -->
    <div id="ask-modal-sheet" 
         class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-2xl transition-transform duration-300 transform translate-y-full max-h-[85%] flex flex-col z-10 text-right">
        
        <!-- مقبض السحب العلوي -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto mb-3 shrink-0"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">contact_support</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">اطرح سؤالك على الطبيب</h3>
                    <p class="text-[9px] text-clinic-muted font-bold">إجابة سريرية خاصة من {{ $doctorName }}</p>
                </div>
            </div>

            <button type="button" 
                    id="btn-close-ask-modal"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">close</span>
            </button>
        </div>

        <!-- جسم النموذج داخل الـ Scroll -->
        <form id="ask-doctor-form" class="flex-1 overflow-y-auto hide-scrollbar space-y-3 py-3">
            <!-- اختيار التخصص / الموضوع -->
            <div class="space-y-1">
                <label class="text-[10px] font-black text-clinic-text block">تصنيف الاستشارة</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="ask_category" value="ضغط الدم" checked class="peer sr-only" />
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-muted peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 peer-checked:text-clinic-primary text-center text-[11px] font-bold transition-all">
                            ضغط الدم والنبض
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="ask_category" value="أدوية القلب" class="peer sr-only" />
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-muted peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 peer-checked:text-clinic-primary text-center text-[11px] font-bold transition-all">
                            أدوية القلب والجرعات
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="ask_category" value="القسطرة" class="peer sr-only" />
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-muted peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 peer-checked:text-clinic-primary text-center text-[11px] font-bold transition-all">
                            القسطرة والدعامات
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="ask_category" value="أخرى" class="peer sr-only" />
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-muted peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 peer-checked:text-clinic-primary text-center text-[11px] font-bold transition-all">
                            استشارة عامة
                        </div>
                    </label>
                </div>
            </div>

            <!-- عنوان السؤال المختصر -->
            <div class="space-y-1">
                <label class="text-[10px] font-black text-clinic-text block">عنوان السؤال باختصار</label>
                <input type="text" 
                       id="ask-title-input" 
                       required
                       placeholder="مثال: تسارع نبضات القلب بعد المجهود الخفيف" 
                       class="w-full bg-clinic-bg-subtle text-clinic-text placeholder:text-clinic-muted/70 text-xs rounded-xl border border-clinic-border px-3 py-2 focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary/20 transition-all font-medium" />
            </div>

            <!-- تفاصيل الأعراض والتاريخ الطبي -->
            <div class="space-y-1">
                <label class="text-[10px] font-black text-clinic-text block">تفاصيل الأعراض والمدة</label>
                <textarea id="ask-details-input" 
                          rows="3" 
                          required
                          placeholder="اشرح منذ متى بدأت الأعراض، وما إذا كنت تتناول أدوية حالياً..." 
                          class="w-full bg-clinic-bg-subtle text-clinic-text placeholder:text-clinic-muted/70 text-xs rounded-xl border border-clinic-border p-2.5 focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary/20 transition-all font-medium resize-none"></textarea>
            </div>

            <!-- تنبيه الخصوصية والأمان -->
            <div class="p-2.5 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/60 flex items-start gap-2 text-[9px] text-clinic-muted leading-relaxed">
                <span class="material-symbols-outlined text-clinic-primary text-[15px] shrink-0 mt-0.5">lock</span>
                <p>سؤالك مشفر ومحمي. لن يظهر اسمك في حال نشر الإجابة في بنك الأسئلة إلا بموافقتك المسبقة.</p>
            </div>
        </form>

        <!-- أزرار الإجراءات السفلية -->
        <div class="pt-2.5 border-t border-clinic-border/60 flex items-center gap-2 shrink-0">
            <button type="button" 
                    id="btn-cancel-ask"
                    class="w-1/3 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-text text-xs font-bold py-2.5 rounded-xl transition-all cursor-pointer">
                إلغاء
            </button>
            <button type="submit" 
                    form="ask-doctor-form"
                    id="btn-submit-ask"
                    class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer active:scale-[0.98]">
                <span class="material-symbols-outlined text-[16px]">send</span>
                <span>إرسال السؤال للطبيب</span>
            </button>
        </div>

    </div>
</div>
