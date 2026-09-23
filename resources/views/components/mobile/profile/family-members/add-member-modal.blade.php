<!-- 🔹 مودال إضافة فرد جديد للعائلة (Bottom Sheet Modal) -->
<div id="add-family-member-modal"
     class="hidden absolute inset-0 z-[100] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="rtl">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closeAddFamilyMemberModal && window.closeAddFamilyMemberModal()"></div>

    <!-- بطاقة المحتوى السفلية -->
    <div
        class="relative w-full max-h-[90%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-right animate-slideUp">

        <!-- مقبض السحب العلوي -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1 mb-2"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                </div>
                <div>
                    <h3 id="add-modal-title" class="text-xs font-black text-clinic-text">إضافة فرد جديد للملف العائلي</h3>
                    <p id="add-modal-subtitle" class="text-[10px] text-clinic-muted font-medium">تسجيل تابع جديد لمتابعة الحجوزات والسجل الصحي</p>
                </div>
            </div>
            <button type="button"
                    onclick="window.closeAddFamilyMemberModal && window.closeAddFamilyMemberModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- اختيار صلة القرابة -->
        <div class="space-y-1.5">
            <label class="text-[10px] font-black text-clinic-text block">صلة القرابة:</label>
            <div class="grid grid-cols-3 gap-2" id="member-relation-selector">
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-primary text-white text-[10px] font-black shadow-2xs cursor-pointer text-center transition-all truncate"
                        data-relation="الزوجة">الزوجة
                </button>
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-relation="الابن">الابن
                </button>
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-relation="الابنة">الابنة
                </button>
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-relation="الوالد">الوالد
                </button>
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-relation="الوالدة">الوالدة
                </button>
                <button type="button"
                        class="mem-rel-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-relation="أخرى">صلة أخرى
                </button>
            </div>
        </div>

        @php
            $bloodOptions = [
                ['value' => 'A+', 'label' => 'A+ (موجب)'],
                ['value' => 'A-', 'label' => 'A- (سالب)'],
                ['value' => 'B+', 'label' => 'B+ (موجب)'],
                ['value' => 'B-', 'label' => 'B- (سالب)'],
                ['value' => 'O+', 'label' => 'O+ (موجب)'],
                ['value' => 'O-', 'label' => 'O- (سالب)'],
                ['value' => 'AB+', 'label' => 'AB+ (موجب)'],
                ['value' => 'AB-', 'label' => 'AB- (سالب)'],
                ['value' => 'غير معروف', 'label' => 'غير محدد بعد'],
            ];
        @endphp

            <!-- الاسم بالكامل -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">الاسم رباعي (كما في بطاقة الهوية أو شهادة الميلاد):</label>
            <input type="text"
                   id="member-input-name"
                   placeholder="مثلاً: مريم محمد عبد الله"
                   class="w-full h-11 bg-clinic-card border border-clinic-border rounded-2xl px-3.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-right"/>
            <p id="member-name-error" class="text-[10px] text-rose-500 font-bold hidden flex items-center gap-1 mt-0.5">
                <span class="material-symbols-outlined text-[13px]">error</span>
                <span>يرجى كتابة اسم التابع بالكامل</span>
            </p>
        </div>

        <!-- صف: العمر وفصيلة الدم -->
        <div class="grid grid-cols-2 gap-2.5">
            <div class="space-y-1">
                <label class="text-[10px] font-black text-clinic-text block">العمر (بالسنوات):</label>
                <input type="text"
                       inputmode="numeric"
                       pattern="[0-9]*"
                       maxlength="3"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       id="member-input-age"
                       placeholder="مثلاً: 8"
                       class="w-full h-11 bg-clinic-card border border-clinic-border rounded-2xl px-3.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none transition-colors text-right font-mono"/>
            </div>

            <div class="space-y-1">
                <label class="text-[10px] font-black text-clinic-text block">فصيلة الدم:</label>
                <x-mobile.ui.select
                    name="member_blood"
                    id="member-input-blood"
                    :options="$bloodOptions"
                    value="A+"
                    placeholder="اختر فصيلة الدم..."
                    triggerClass="h-11"
                />
            </div>
        </div>

        <!-- الرقم القومي / رقم شهادة الميلاد -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">الرقم القومي / رقم شهادة الميلاد (اختياري للربط التأميني):</label>
            <input type="text"
                   inputmode="numeric"
                   maxlength="14"
                   oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                   id="member-input-nid"
                   placeholder="14 رقماً قومياً..."
                   class="w-full h-11 bg-clinic-card border border-clinic-border rounded-2xl px-3.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-right font-mono"/>
        </div>

        <!-- الحساسية أو ملاحظات صحية -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">حساسية دوائية أو أمراض مزمنة (اختياري):</label>
            <input type="text"
                   id="member-input-notes"
                   placeholder="مثلاً: حساسية البنسلين، أو لا توجد..."
                   class="w-full h-11 bg-clinic-card border border-clinic-border rounded-2xl px-3.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-right"/>
        </div>

        <!-- أزرار الإجراء السفلية -->
        <div class="grid grid-cols-2 gap-2.5 pt-2">
            <button type="button"
                    onclick="window.submitNewFamilyMember && window.submitNewFamilyMember()"
                    class="h-11 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-md shadow-clinic-primary/25 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span id="add-modal-submit-btn-text">حفظ وإضافة التابع</span>
            </button>
            <button type="button"
                    onclick="window.closeAddFamilyMemberModal && window.closeAddFamilyMemberModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>إلغاء</span>
            </button>
        </div>

    </div>
</div>
