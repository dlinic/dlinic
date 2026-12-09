{{-- 
    ==============================================================================
    🩺 Telehealth Consultation E-Prescription & Recommendation Bottom Sheet Modal
    Section 6: Doctor & Authorized Staff Admin Hub
    ==============================================================================
--}}
<div id="consultation-prescription-modal-wrapper"
     class="hidden fixed inset-0 z-50 flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="prescription-modal-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         onclick="window.closePrescriptionModal && window.closePrescriptionModal()">
    </div>

    <!-- نافذة تحرير الروشتة السفلية (Bottom Sheet) -->
    <div id="prescription-modal-sheet"
         class="relative w-full max-w-lg bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-4 sm:p-5 max-h-[92vh] z-10 transform translate-y-full transition-transform duration-300 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col text-start overflow-hidden">
        
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors mb-3 shrink-0"
             onclick="window.closePrescriptionModal && window.closePrescriptionModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/15 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">medication</span>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-black text-clinic-text">{{ __('إصدار توصية أو روشتة إلكترونية') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('توثيق الخطة العلاجية عقب انتهاء مكالمة الفيديو') }}</p>
                </div>
            </div>

            <button type="button"
                    onclick="window.closePrescriptionModal && window.closePrescriptionModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-border/40 text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- نموذج كتابة الروشتة (Scrollable Body) -->
        <form id="consultation-prescription-form"
              method="POST"
              enctype="multipart/form-data"
              onsubmit="window.handlePrescriptionSubmit(event)"
              class="flex-1 overflow-y-auto space-y-3.5 py-3.5 px-0.5 hide-scrollbar">
            @csrf

            <!-- كارت بيانات المريض وموعد الاستشارة -->
            <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3 border border-clinic-border/60 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] text-clinic-muted font-bold">{{ __('بيانات المريض المستفيد:') }}</span>
                    <span id="rx-patient-badge" class="text-[9.5px] font-mono font-bold text-clinic-primary bg-clinic-primary/10 border border-clinic-primary/20 px-2 py-0.5 rounded-md">
                        {{ __('استشارة فيديو') }}
                    </span>
                </div>
                <div class="flex items-center justify-between text-xs font-black text-clinic-text">
                    <span id="rx-patient-name">-</span>
                    <span id="rx-patient-age" class="text-clinic-muted font-normal text-[11px]">-</span>
                </div>
                <div class="flex items-center justify-between text-[10px] text-clinic-muted border-t border-clinic-border/40 pt-1.5 font-medium">
                    <span id="rx-doctor-name">{{ __('الطبيب المعالج:') }} {{ $data['doctor_name'] ?? __('طبيب العيادة') }}</span>
                    <span id="rx-call-time">{{ __('اليوم') }}</span>
                </div>
            </div>

            <!-- 1. عنوان الروشتة أو التشخيص الطبي -->
            <div class="space-y-1">
                <label for="rx_title" class="text-[11px] font-bold text-clinic-text flex items-center gap-1">
                    <span>{{ __('التشخيص أو عنوان الاستشارة:') }}</span>
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="title"
                       id="rx_title"
                       required
                       placeholder="{{ __('مثال: التهاب الحلق الحاد، فحص دوري لمتابعة الضغط...') }}"
                       class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-colors" />
            </div>

            <!-- 2. التوصيات والتعليمات الطبية السريرية -->
            <div class="space-y-1">
                <label for="rx_recommendations" class="text-[11px] font-bold text-clinic-text block">
                    {{ __('التوصيات والتعليمات الطبية للمريض:') }}
                </label>
                <textarea name="recommendations"
                          id="rx_recommendations"
                          rows="3"
                          placeholder="{{ __('مثال: الراحة التامة، شرب سوائل دافئة بكثرة، الابتعاد عن التيارات الهوائية، إعادة الفحص بعد أسبوع...') }}"
                          class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-colors resize-none"></textarea>
            </div>

            <!-- 3. قائمة الأدوية والجرعات (Repeater) -->
            <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border space-y-2.5">
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">pill</span>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('الأدوية والجرعات') }}</h4>
                    </div>
                    <button type="button"
                            onclick="window.addMedicationRow()"
                            class="inline-flex items-center gap-1 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/25 text-[10.5px] font-black px-2.5 py-1 rounded-xl transition-all cursor-pointer active:scale-95">
                        <span class="material-symbols-outlined text-[14px]">add</span>
                        <span>{{ __('إضافة دواء') }}</span>
                    </button>
                </div>

                <div id="rx-medications-container" class="space-y-2.5">
                    <!-- صفوف الأدوية المضافة ديناميكياً -->
                </div>
            </div>

            <!-- 4. خيارات إعادة الصرف (Refill) -->
            <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/60 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">autorenew</span>
                        <span class="text-xs font-black text-clinic-text">{{ __('إعادة الصرف (Refill)') }}</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox"
                               name="is_refillable"
                               id="rx_is_refillable"
                               value="1"
                               onchange="window.toggleRefillsSection(this.checked)"
                               class="sr-only peer">
                        <div class="w-10 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>

                <div id="rx-refills-options" class="hidden space-y-1 pt-1 border-t border-clinic-border/40">
                    <label for="rx_refills_allowed" class="text-[10px] font-bold text-clinic-muted block">
                        {{ __('عدد مرات تكرار الصرف المسموحة للمريض:') }}
                    </label>
                    <select name="refills_allowed"
                            id="rx_refills_allowed"
                            class="w-full bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                        <option value="1">{{ __('مرة واحدة (1 تكرار)') }}</option>
                        <option value="2">{{ __('مرتان (2 تكرار)') }}</option>
                        <option value="3">{{ __('3 مرات (3 تكرار)') }}</option>
                    </select>
                </div>
            </div>

            <!-- 5. إرفاق ملف أو صورة للروشتة الورقية (اختياري) -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-bold text-clinic-text flex items-center justify-between">
                    <span>{{ __('إرفاق صورة روشتة أو تقرير PDF (اختياري):') }}</span>
                    <span class="text-[9.5px] text-clinic-muted font-normal">{{ __('اختياري') }}</span>
                </label>
                <div class="relative border-2 border-dashed border-clinic-border rounded-2xl p-3 text-center bg-clinic-card hover:bg-clinic-bg-subtle/50 transition-colors">
                    <input type="file"
                           name="file"
                           id="rx_file"
                           accept=".pdf,image/png,image/jpeg,image/webp"
                           onchange="window.handleRxFileChange(this)"
                           class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10" />
                    <div class="flex items-center justify-center gap-2 text-xs text-clinic-muted">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">cloud_upload</span>
                        <span id="rx_file_label" class="font-bold">{{ __('اضغط لاختيار صورة أو ملف PDF') }}</span>
                    </div>
                </div>
                <p class="text-[9.5px] text-clinic-muted leading-relaxed">
                    {{ __('ملاحظة: في حال عدم إرفاق ملف، يولد النظام تلقائياً وثيقة روشتة رقمية رسمية معتمدة قابلة للتحميل والطباعة.') }}
                </p>
            </div>

            <!-- أزرار الإجراءات وحالة الإرسال -->
            <div class="pt-2 space-y-2">
                <button type="submit"
                        id="btn-submit-prescription"
                        class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white font-black text-xs py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">verified</span>
                    <span id="btn-submit-rx-text">{{ __('اعتماد وإصدار الروشتة للمريض') }}</span>
                </button>

                <button type="button"
                        onclick="window.closePrescriptionModal && window.closePrescriptionModal()"
                        class="w-full py-2.5 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-border/40 border border-clinic-border text-clinic-text text-xs font-bold transition-all flex items-center justify-center cursor-pointer">
                    <span>{{ __('إلغاء') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
